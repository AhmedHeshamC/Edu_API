<?php

namespace Tests\Feature\Workflow;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Grade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Cache;

class StudentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles for testing
        $roles = ['teacher', 'student', 'admin'];
        foreach ($roles as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
            Role::create(['name' => $role, 'guard_name' => 'sanctum']);
        }
    }

    /**
     * Test complete student workflow: register -> browse courses -> enroll -> submit assignments -> view grades.
     *
     * @return void
     */
    public function test_complete_student_workflow()
    {
        // 1. Setup Teacher and Course with Assignments
        $teacher = User::create([
            'name' => 'Course Instructor',
            'email' => 'instructor@workflow.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Full Stack Web Development',
            'description' => 'Learn modern web development from frontend to backend',
            'teacher_id' => $teacher->id,
        ]);

        $assignments = [];
        for ($i = 1; $i <= 3; $i++) {
            $assignments[] = Assignment::create([
                'title' => "Assignment {$i}: Web Project",
                'description' => "Complete web project {$i} demonstrating advanced concepts",
                'due_date' => now()->addDays(14 + ($i * 7)),
                'max_score' => 100 + ($i * 10),
                'course_id' => $course->id,
            ]);
        }

        // 2. Student Registration
        $studentData = [
            'name' => 'Alice Student',
            'email' => 'alice@workflow.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $registerResponse = $this->postJson('/api/v1/register', $studentData);
        $registerResponse->assertStatus(201)
                        ->assertJsonStructure(['id', 'name', 'email']);

        // 3. Student Login
        $loginResponse = $this->postJson('/api/v1/login', [
            'email' => $studentData['email'],
            'password' => $studentData['password'],
        ]);

        $loginResponse->assertStatus(200)
                     ->assertJsonStructure(['user', 'token']);

        $token = $loginResponse->json('token');
        $student = User::where('email', $studentData['email'])->first();
        $student->assignRole('student');

        // 4. Browse Available Courses (Test Caching)
        Cache::flush();

        $firstBrowseResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $firstBrowseResponse->assertStatus(200)
                           ->assertJsonStructure([
                                'data' => [
                                    '*' => ['id', 'title', 'description', 'teacher', 'created_at']
                                ],
                                'links',
                                'meta'
                            ]);

        // Verify our course is available
        $courseIds = collect($firstBrowseResponse->json('data'))->pluck('id');
        $this->assertTrue($courseIds->contains($course->id));

        // Test cache hit on second request
        $secondBrowseResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $secondBrowseResponse->assertStatus(200);
        $this->assertEquals($firstBrowseResponse->json(), $secondBrowseResponse->json());

        // 5. Enroll in Course
        $enrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $enrollResponse->assertStatus(200)
                      ->assertJson(['message' => 'Successfully enrolled in the course']);

        // Verify enrollment
        $this->assertTrue($course->students()->where('user_id', $student->id)->exists());

        // 6. Test Double Enrollment Prevention
        $duplicateEnrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $duplicateEnrollResponse->assertStatus(409)
                               ->assertJson(['message' => 'Already enrolled in this course']);

        // 7. Submit Assignments
        $submissions = [];
        foreach ($assignments as $index => $assignment) {
            $submissionData = [
                'content' => "This is my submission for Assignment " . ($index + 1) . ". " .
                            "I have completed all requirements and demonstrated understanding " .
                            "of the key concepts covered in this assignment. " .
                            "The solution includes proper error handling, validation, " .
                            "and follows best practices for clean code.",
            ];

            $submissionResponse = $this->withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

            $submissionResponse->assertStatus(201)
                              ->assertJsonStructure(['id', 'content', 'assignment_id', 'student_id']);

            $submissions[] = $submissionResponse->json('id');
        }

        // 8. Verify Submissions Exist
        foreach ($submissions as $submissionId) {
            $submission = Submission::find($submissionId);
            $this->assertNotNull($submission);
            $this->assertEquals($student->id, $submission->student_id);
        }

        // 9. Test Submission to Non-Existent Assignment
        $nonExistentSubmissionResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/999/submissions", [
            'content' => 'This should fail',
        ]);

        $nonExistentSubmissionResponse->assertStatus(403); // Authorization fails before 404

        // 10. Test Resubmission (should fail or be handled appropriately)
        $firstAssignment = $assignments[0];
        $resubmitResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$firstAssignment->id}/submissions", [
            'content' => 'This is a resubmission attempt',
        ]);

        // This should either update the existing submission or return an appropriate error
        $this->assertContains($resubmitResponse->status(), [201, 409, 422]);

        // 11. Test Enrollment in Non-Existent Course
        $nonExistentEnrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/999/enroll");

        $nonExistentEnrollResponse->assertStatus(403);

        // 12. Test Unauthorized Actions
        $unauthorizedCourseCreation = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', [
            'title' => 'Student Created Course',
            'description' => 'This should fail',
        ]);

        $unauthorizedCourseCreation->assertStatus(403);

        // 13. Test Assignment Creation (Should Fail)
        $unauthorizedAssignmentCreation = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/assignments", [
            'title' => 'Student Assignment',
            'description' => 'This should fail',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ]);

        $unauthorizedAssignmentCreation->assertStatus(403);

        // 14. Test Data Integrity
        $finalStudentCheck = User::with(['courses', 'submissions'])->find($student->id);

        $this->assertNotNull($finalStudentCheck);
        $this->assertEquals($studentData['name'], $finalStudentCheck->name);
        $this->assertEquals($studentData['email'], $finalStudentCheck->email);
        $this->assertCount(1, $finalStudentCheck->courses);
        $this->assertEquals($course->id, $finalStudentCheck->courses->first()->id);
        $this->assertCount(3, $finalStudentCheck->submissions);

        // 15. Test Teacher Cannot Enroll in Own Course
        $teacherEnrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacher->createToken('auth_token')->plainTextToken,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $teacherEnrollResponse->assertStatus(403);

        // 16. Test Course Cache Invalidation
        // Create a new course to test cache invalidation
        Cache::flush();

        $beforeCreationResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $courseCountBefore = count($beforeCreationResponse->json('data'));

        $teacherToken = $teacher->createToken('auth_token')->plainTextToken;
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson('/api/v1/courses', [
            'title' => 'New Course After Cache Test',
            'description' => 'Testing cache invalidation',
        ]);

        $afterCreationResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $courseCountAfter = count($afterCreationResponse->json('data'));
        $this->assertEquals($courseCountBefore + 1, $courseCountAfter);
    }

    /**
     * Test student edge cases and error handling.
     *
     * @return void
     */
    public function test_student_edge_cases()
    {
        $teacher = User::create([
            'name' => 'Edge Teacher',
            'email' => 'edge@teacher.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $student = User::create([
            'name' => 'Edge Student',
            'email' => 'edge@student.com',
            'password' => 'password123',
        ]);
        $student->assignRole('student');

        $studentToken = $student->createToken('auth_token')->plainTextToken;

        // Test enrollment without courses
        $emptyCoursesResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $emptyCoursesResponse->assertStatus(200)
                            ->assertJsonCount(0, 'data');

        // Create a course and test enrollment
        $course = Course::create([
            'title' => 'Edge Testing Course',
            'description' => 'Course for edge case testing',
            'teacher_id' => $teacher->id,
        ]);

        // Test enrollment in course with no assignments
        $enrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $enrollResponse->assertStatus(200);

        // Test submission to assignment that doesn't exist in enrolled course
        $nonExistentAssignmentResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/assignments/999/submissions", [
            'content' => 'Test content',
        ]);

        $nonExistentAssignmentResponse->assertStatus(403);

        // Test empty submission content
        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Assignment for testing',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        $emptySubmissionResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", [
            'content' => '',
        ]);

        $emptySubmissionResponse->assertStatus(422)
                               ->assertJsonValidationErrors(['content']);
    }
}