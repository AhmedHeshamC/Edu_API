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

class TeacherWorkflowTest extends TestCase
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
     * Test complete teacher workflow: create course -> create assignments -> view submissions -> grade.
     *
     * @return void
     */
    public function test_complete_teacher_workflow()
    {
        // 1. Teacher Registration
        $teacherData = [
            'name' => 'John Teacher',
            'email' => 'teacher@workflow.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $registerResponse = $this->postJson('/api/v1/register', $teacherData);
        $registerResponse->assertStatus(201)
                        ->assertJsonStructure(['id', 'name', 'email']);

        // 2. Teacher Login
        $loginResponse = $this->postJson('/api/v1/login', [
            'email' => $teacherData['email'],
            'password' => $teacherData['password'],
        ]);

        $loginResponse->assertStatus(200)
                     ->assertJsonStructure(['user', 'token']);

        $token = $loginResponse->json('token');
        $teacher = User::where('email', $teacherData['email'])->first();
        $teacher->assignRole('teacher');

        // 3. Create Course
        $courseData = [
            'title' => 'Advanced Laravel Development',
            'description' => 'Master Laravel with advanced concepts and real-world projects',
        ];

        $courseResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', $courseData);

        $courseResponse->assertStatus(201)
                      ->assertJsonStructure(['id', 'title', 'description', 'teacher_id', 'created_at']);

        $courseId = $courseResponse->json('id');

        // 4. Create Multiple Assignments
        $assignments = [
            [
                'title' => 'Build a REST API',
                'description' => 'Create a complete REST API using Laravel with authentication and authorization',
                'due_date' => now()->addDays(14)->toDateTimeString(),
                'max_score' => 100,
            ],
            [
                'title' => 'Database Design Project',
                'description' => 'Design and implement a complex database schema with relationships and migrations',
                'due_date' => now()->addDays(21)->toDateTimeString(),
                'max_score' => 150,
            ],
            [
                'title' => 'Testing Suite',
                'description' => 'Write comprehensive unit and feature tests for a Laravel application',
                'due_date' => now()->addDays(28)->toDateTimeString(),
                'max_score' => 120,
            ],
        ];

        $createdAssignments = [];
        foreach ($assignments as $assignmentData) {
            $assignmentResponse = $this->withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->postJson("/api/v1/courses/{$courseId}/assignments", $assignmentData);

            $assignmentResponse->assertStatus(201)
                            ->assertJsonStructure(['id', 'title', 'description', 'course_id']);

            $createdAssignments[] = $assignmentResponse->json('id');
        }

        // 5. Verify Course Listing (Test Caching)
        Cache::flush(); // Clear cache to test fresh data

        $firstCoursesCall = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $firstCoursesCall->assertStatus(200)
                        ->assertJsonStructure([
                            'data' => [
                                '*' => ['id', 'title', 'description', 'teacher', 'created_at']
                            ],
                            'links',
                            'meta'
                        ]);

        // Verify our course is in the list
        $courseIds = collect($firstCoursesCall->json('data'))->pluck('id');
        $this->assertTrue($courseIds->contains($courseId));

        // Second call should use cache
        $secondCoursesCall = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $secondCoursesCall->assertStatus(200);
        $this->assertEquals($firstCoursesCall->json(), $secondCoursesCall->json());

        // 6. Create Students for Testing
        $students = [];
        for ($i = 1; $i <= 3; $i++) {
            $student = User::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@workflow.com",
                'password' => 'password123',
            ]);
            $student->assignRole('student');
            $students[] = $student;
        }

        // 7. Enroll Students in Course (Teacher View)
        foreach ($students as $student) {
            $enrollResponse = $this->withHeaders([
                'Authorization' => 'Bearer ' . $student->createToken('auth_token')->plainTextToken,
            ])->postJson("/api/v1/courses/{$courseId}/enroll");

            $enrollResponse->assertStatus(200)
                          ->assertJson(['message' => 'Successfully enrolled in the course']);
        }

        // 8. Check Submissions for Each Assignment
        foreach ($createdAssignments as $assignmentId) {
            $submissionsResponse = $this->withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->getJson("/api/v1/assignments/{$assignmentId}/submissions");

            $submissionsResponse->assertStatus(200)
                              ->assertJsonCount(0); // No submissions yet
        }

        // 9. Test Rate Limiting (Login Attempts)
        Cache::flush(); // Clear rate limiter cache

        $failedLoginAttempts = 0;
        for ($i = 0; $i < 6; $i++) {
            $response = $this->postJson('/api/v1/login', [
                'email' => $teacherData['email'],
                'password' => 'wrongpassword',
            ]);

            if ($response->status() === 429) {
                $failedLoginAttempts = $i + 1;
                break;
            }
        }

        $this->assertGreaterThanOrEqual(5, $failedLoginAttempts, 'Rate limiting should kick in after 5 attempts');

        // 10. Verify Course Data Integrity
        $finalCourseCheck = Course::with(['assignments', 'students'])->find($courseId);

        $this->assertNotNull($finalCourseCheck);
        $this->assertEquals($courseData['title'], $finalCourseCheck->title);
        $this->assertEquals($courseData['description'], $finalCourseCheck->description);
        $this->assertEquals($teacher->id, $finalCourseCheck->teacher_id);
        $this->assertCount(3, $finalCourseCheck->assignments);
        $this->assertCount(3, $finalCourseCheck->students);

        // 11. Test Teacher Cannot Enroll in Own Course
        $teacherEnrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$courseId}/enroll");

        $teacherEnrollResponse->assertStatus(403);

        // 12. Test Unauthorized Access to Other Teacher's Course
        $otherTeacher = User::create([
            'name' => 'Other Teacher',
            'email' => 'other@workflow.com',
            'password' => 'password123',
        ]);
        $otherTeacher->assignRole('teacher');

        $otherTeacherToken = $otherTeacher->createToken('auth_token')->plainTextToken;

        $unauthorizedAssignmentResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $otherTeacherToken,
        ])->postJson("/api/v1/courses/{$courseId}/assignments", [
            'title' => 'Unauthorized Assignment',
            'description' => 'This should fail',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ]);

        $unauthorizedAssignmentResponse->assertStatus(403);
    }

    /**
     * Test course creation validation and edge cases.
     *
     * @return void
     */
    public function test_course_creation_edge_cases()
    {
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@edge.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $token = $teacher->createToken('auth_token')->plainTextToken;

        // Test empty title
        $response1 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', [
            'title' => '',
            'description' => 'Valid description',
        ]);

        $response1->assertStatus(422)
                  ->assertJsonValidationErrors(['title']);

        // Test empty description
        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', [
            'title' => 'Valid Title',
            'description' => '',
        ]);

        $response2->assertStatus(422)
                  ->assertJsonValidationErrors(['description']);

        // Test maximum title length
        $longTitle = str_repeat('a', 300);
        $response3 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', [
            'title' => $longTitle,
            'description' => 'Valid description',
        ]);

        $response3->assertStatus(422)
                  ->assertJsonValidationErrors(['title']);
    }
}