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

class BasicWorkflowTest extends TestCase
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
     * Test basic end-to-end workflow: Teacher creates course, student enrolls and submits.
     *
     * @return void
     */
    public function test_basic_end_to_end_workflow()
    {
        // 1. Create Teacher and Student
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@basic.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $student = User::create([
            'name' => 'Test Student',
            'email' => 'student@basic.com',
            'password' => 'password123',
        ]);
        $student->assignRole('student');

        // 2. Teacher creates course
        $teacherToken = $teacher->createToken('auth_token')->plainTextToken;

        $courseResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson('/api/v1/courses', [
            'title' => 'Basic Test Course',
            'description' => 'A basic course for testing the complete workflow',
        ]);

        $courseResponse->assertStatus(201);
        $courseId = $courseResponse->json('id');

        // 3. Student views courses (test caching)
        Cache::flush();

        $studentToken = $student->createToken('auth_token')->plainTextToken;

        $firstCoursesCall = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $firstCoursesCall->assertStatus(200)
                        ->assertJsonStructure([
                            'data' => [
                                '*' => ['id', 'title', 'description', 'teacher', 'created_at']
                            ]
                        ]);

        // Find our course in the response
        $courseData = collect($firstCoursesCall->json('data'))
            ->firstWhere('id', $courseId);
        $this->assertNotNull($courseData);
        $this->assertEquals('Basic Test Course', $courseData['title']);

        // Test cache hit
        $secondCoursesCall = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $secondCoursesCall->assertStatus(200);
        $this->assertEquals($firstCoursesCall->json(), $secondCoursesCall->json());

        // 4. Student enrolls in course
        $this->actingAs($student);
        $enrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/courses/{$courseId}/enroll");

        $enrollResponse->assertStatus(200)
                      ->assertJson(['message' => 'Successfully enrolled in the course']);

        // 5. Teacher creates assignment
        $this->actingAs($teacher);
        $assignmentResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson("/api/v1/courses/{$courseId}/assignments", [
            'title' => 'Basic Assignment',
            'description' => 'A basic assignment for workflow testing',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ]);

        if (!$assignmentResponse->isSuccessful()) {
            dump([
                'assignment_creation_failed' => [
                    'status' => $assignmentResponse->status(),
                    'content' => $assignmentResponse->json(),
                    'course_id' => $courseId,
                    'acting_as_teacher_id' => $teacher->id,
                ]
            ]);
        }
        $assignmentResponse->assertStatus(201);
        $assignmentId = $assignmentResponse->json('id');

        // 6. Student submits assignment
        $this->actingAs($student);
        $submissionResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/assignments/{$assignmentId}/submissions", [
            'content' => 'This is my basic assignment submission. I have completed all requirements and demonstrated understanding of the course material.',
        ]);

        $submissionResponse->assertStatus(201);
        $submissionId = $submissionResponse->json('id');

        // 7. Teacher views submissions
        $this->actingAs($teacher);
        $submissionsResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->getJson("/api/v1/assignments/{$assignmentId}/submissions");

        $submissionsResponse->assertStatus(200)
                           ->assertJsonCount(1);

        $submissionData = $submissionsResponse->json()[0];
        $this->assertEquals($submissionId, $submissionData['id']);
        $this->assertEquals($student->id, $submissionData['student_id']);

        // 8. Teacher grades submission
        $this->actingAs($teacher);
        $gradeResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson("/api/v1/submissions/{$submissionId}/grade", [
            'score' => 85,
            'feedback' => 'Good work! Your submission demonstrates understanding of the key concepts. Consider adding more detail to your explanations.',
        ]);

        $gradeResponse->assertStatus(201)
                     ->assertJsonStructure(['id', 'score', 'feedback', 'graded_by']);

        // 9. Verify the grade
        $gradedSubmissionsResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->getJson("/api/v1/assignments/{$assignmentId}/submissions");

        $gradedSubmissionsResponse->assertStatus(200);

        $gradedSubmissionData = $gradedSubmissionsResponse->json()[0];
        $this->assertNotNull($gradedSubmissionData['grade']);
        $this->assertEquals(85, $gradedSubmissionData['grade']['score']);

        // 10. Student views their grade
        $studentSubmissionsResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson("/api/v1/assignments/{$assignmentId}/submissions");

        $studentSubmissionsResponse->assertStatus(200);

        $studentSubmissionData = $studentSubmissionsResponse->json()[0];
        $this->assertEquals(85, $studentSubmissionData['grade']['score']);
        $this->assertStringContains('Good work!', $studentSubmissionData['grade']['feedback']);

        // 11. Test rate limiting (basic test)
        Cache::flush();

        $failedAttempts = 0;
        for ($i = 0; $i < 6; $i++) {
            $response = $this->postJson('/api/v1/login', [
                'email' => 'student@basic.com',
                'password' => 'wrongpassword',
            ]);

            if ($response->status() === 429) {
                $failedAttempts = $i + 1;
                break;
            }
        }

        $this->assertGreaterThanOrEqual(5, $failedAttempts, 'Rate limiting should work');

        // 12. Verify final state
        $finalCourse = Course::with(['assignments', 'students', 'assignments.submissions.grade'])
            ->find($courseId);

        $this->assertNotNull($finalCourse);
        $this->assertEquals(1, $finalCourse->assignments->count());
        $this->assertEquals(1, $finalCourse->students->count());
        $this->assertEquals($student->id, $finalCourse->students->first()->id);

        $finalAssignment = $finalCourse->assignments->first();
        $this->assertEquals(1, $finalAssignment->submissions->count());
        $this->assertNotNull($finalAssignment->submissions->first()->grade);

        // 13. Test unauthorized access
        $unauthorizedResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/courses/{$courseId}/assignments", [
            'title' => 'Unauthorized Assignment',
            'description' => 'This should fail',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ]);

        $unauthorizedResponse->assertStatus(403);
    }

    /**
     * Test caching behavior with multiple users.
     *
     * @return void
     */
    public function test_caching_with_multiple_users()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Cache Teacher',
            'email' => 'cache@teacher.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Cache Test Course',
            'description' => 'Course for testing caching behavior',
            'teacher_id' => $teacher->id,
        ]);

        // Create multiple students
        $students = [];
        for ($i = 1; $i <= 3; $i++) {
            $student = User::create([
                'name' => "Cache Student {$i}",
                'email' => "student{$i}@cache.com",
                'password' => 'password123',
            ]);
            $student->assignRole('student');
            $students[] = $student;
        }

        // Clear cache
        Cache::flush();

        // First student requests courses (cache miss)
        $firstStudentToken = $students[0]->createToken('auth_token')->plainTextToken;
        $firstResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $firstStudentToken,
        ])->getJson('/api/v1/courses');

        $firstResponse->assertStatus(200);
        $this->assertCount(1, $firstResponse->json('data'));

        // Second student requests courses (cache hit)
        $secondStudentToken = $students[1]->createToken('auth_token')->plainTextToken;
        $secondResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $secondStudentToken,
        ])->getJson('/api/v1/courses');

        $secondResponse->assertStatus(200);
        $this->assertEquals($firstResponse->json(), $secondResponse->json());

        // Third student requests courses (cache hit)
        $thirdStudentToken = $students[2]->createToken('auth_token')->plainTextToken;
        $thirdResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $thirdStudentToken,
        ])->getJson('/api/v1/courses');

        $thirdResponse->assertStatus(200);
        $this->assertEquals($firstResponse->json(), $thirdResponse->json());

        // Teacher creates new course (should invalidate cache)
        $teacherToken = $teacher->createToken('auth_token')->plainTextToken;
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson('/api/v1/courses', [
            'title' => 'New Cache Course',
            'description' => 'This should invalidate the cache',
        ]);

        // Student requests courses again (should see new course)
        $updatedResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $firstStudentToken,
        ])->getJson('/api/v1/courses');

        $updatedResponse->assertStatus(200);
        $this->assertCount(2, $updatedResponse->json('data')); // Should see 2 courses now
    }
}