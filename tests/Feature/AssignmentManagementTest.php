<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class AssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles for testing with both guards
        $roles = ['teacher', 'student', 'admin'];
        foreach ($roles as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
            Role::create(['name' => $role, 'guard_name' => 'sanctum']);
        }
    }

    /**
     * Test that a course teacher can create an assignment.
     *
     * @return void
     */
    public function test_course_teacher_can_create_assignment()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $assignmentData = [
            'title' => 'Laravel Assignment',
            'description' => 'Build a REST API using Laravel',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/assignments", $assignmentData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'title',
                     'description',
                     'due_date',
                     'max_score',
                     'course_id',
                     'created_at',
                     'updated_at',
                 ]);

        $this->assertDatabaseHas('assignments', [
            'title' => 'Laravel Assignment',
            'description' => 'Build a REST API using Laravel',
            'course_id' => $course->id,
            'max_score' => 100,
        ]);
    }

    /**
     * Test that a different teacher cannot create assignment for another teacher's course.
     *
     * @return void
     */
    public function test_different_teacher_cannot_create_assignment_for_others_course()
    {
        // Create first teacher and course
        $teacher1 = User::create([
            'name' => 'Teacher 1',
            'email' => 'teacher1@example.com',
            'password' => 'password',
        ]);
        $teacher1->assignRole('teacher');

        $course = Course::create([
            'title' => 'Teacher 1 Course',
            'description' => 'Course by Teacher 1',
            'teacher_id' => $teacher1->id,
        ]);

        // Create second teacher
        $teacher2 = User::create([
            'name' => 'Teacher 2',
            'email' => 'teacher2@example.com',
            'password' => 'password',
        ]);
        $teacher2->assignRole('teacher');

        $token = $teacher2->createToken('auth_token')->plainTextToken;

        $assignmentData = [
            'title' => 'Unauthorized Assignment',
            'description' => 'This should not be created',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/assignments", $assignmentData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('assignments', [
            'title' => 'Unauthorized Assignment',
            'course_id' => $course->id,
        ]);
    }

    /**
     * Test that a student cannot create an assignment.
     *
     * @return void
     */
    public function test_student_cannot_create_assignment()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        // Create student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        $assignmentData = [
            'title' => 'Student Assignment',
            'description' => 'Students cannot create assignments',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/assignments", $assignmentData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('assignments', [
            'title' => 'Student Assignment',
            'course_id' => $course->id,
        ]);
    }

    /**
     * Test that an admin can create an assignment for any course.
     *
     * @return void
     */
    public function test_admin_can_create_assignment()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        // Create admin
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $admin->assignRole('admin');

        $token = $admin->createToken('auth_token')->plainTextToken;

        $assignmentData = [
            'title' => 'Admin Assignment',
            'description' => 'Assignment created by admin',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/assignments", $assignmentData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('assignments', [
            'title' => 'Admin Assignment',
            'description' => 'Assignment created by admin',
            'course_id' => $course->id,
        ]);
    }

    /**
     * Test that an unauthenticated user cannot create an assignment.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_create_assignment()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        $assignmentData = [
            'title' => 'Unauthorized Assignment',
            'description' => 'This should not be created',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ];

        $response = $this->postJson("/api/v1/courses/{$course->id}/assignments", $assignmentData);

        $response->assertStatus(401);

        $this->assertDatabaseMissing('assignments', [
            'title' => 'Unauthorized Assignment',
            'course_id' => $course->id,
        ]);
    }

    /**
     * Test that assignment creation fails with invalid data.
     *
     * @return void
     */
    public function test_assignment_creation_fails_with_invalid_data()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $invalidData = [
            'title' => '',
            'description' => '',
            'due_date' => 'invalid-date',
            'max_score' => -10,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/assignments", $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title', 'description', 'due_date', 'max_score']);
    }

    /**
     * Test that assignment creation fails for non-existent course.
     *
     * @return void
     */
    public function test_assignment_creation_fails_for_non_existent_course()
    {
        // Create teacher
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $assignmentData = [
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7)->toDateTimeString(),
            'max_score' => 100,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/999/assignments", $assignmentData);

        $response->assertStatus(404);
    }
}