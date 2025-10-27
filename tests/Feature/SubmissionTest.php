<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class SubmissionTest extends TestCase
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
     * Test that an enrolled student can submit an assignment.
     *
     * @return void
     */
    public function test_enrolled_student_can_submit_assignment()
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

        // Create assignment
        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        // Create and enroll student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $token = $student->createToken('auth_token')->plainTextToken;

        $submissionData = [
            'content' => 'This is my assignment submission with detailed explanation.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'content',
                     'assignment_id',
                     'student_id',
                     'created_at',
                     'updated_at',
                 ]);

        $this->assertDatabaseHas('submissions', [
            'content' => 'This is my assignment submission with detailed explanation.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);
    }

    /**
     * Test that a student not enrolled in the course cannot submit an assignment.
     *
     * @return void
     */
    public function test_non_enrolled_student_cannot_submit_assignment()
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

        // Create assignment
        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        // Create student but don't enroll
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        $submissionData = [
            'content' => 'This submission should not be allowed.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('submissions', [
            'content' => 'This submission should not be allowed.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);
    }

    /**
     * Test that a teacher cannot submit an assignment.
     *
     * @return void
     */
    public function test_teacher_cannot_submit_assignment()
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

        // Create assignment
        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $submissionData = [
            'content' => 'Teachers cannot submit assignments.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('submissions', [
            'content' => 'Teachers cannot submit assignments.',
            'assignment_id' => $assignment->id,
            'student_id' => $teacher->id,
        ]);
    }

    /**
     * Test that an admin can submit an assignment (if enrolled).
     *
     * @return void
     */
    public function test_enrolled_admin_can_submit_assignment()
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

        // Create assignment
        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        // Create and enroll admin
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $admin->assignRole('admin');

        $course->students()->attach($admin->id);

        $token = $admin->createToken('auth_token')->plainTextToken;

        $submissionData = [
            'content' => 'Admin submission content.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('submissions', [
            'content' => 'Admin submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $admin->id,
        ]);
    }

    /**
     * Test that an unauthenticated user cannot submit an assignment.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_submit_assignment()
    {
        // Create teacher, course, and assignment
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

        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        $submissionData = [
            'content' => 'Unauthorized submission.',
        ];

        $response = $this->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response->assertStatus(401);

        $this->assertDatabaseMissing('submissions', [
            'content' => 'Unauthorized submission.',
            'assignment_id' => $assignment->id,
        ]);
    }

    /**
     * Test that submission fails with invalid data.
     *
     * @return void
     */
    public function test_submission_fails_with_invalid_data()
    {
        // Create teacher, course, and assignment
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

        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        // Create and enroll student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $token = $student->createToken('auth_token')->plainTextToken;

        $invalidData = [
            'content' => '',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['content']);
    }

    /**
     * Test that submission fails for non-existent assignment.
     *
     * @return void
     */
    public function test_submission_fails_for_non_existent_assignment()
    {
        // Create teacher, course, and student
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

        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $token = $student->createToken('auth_token')->plainTextToken;

        $submissionData = [
            'content' => 'This submission should fail.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/999/submissions", $submissionData);

        $response->assertStatus(404);
    }

    /**
     * Test that a student cannot submit the same assignment twice.
     *
     * @return void
     */
    public function test_student_cannot_submit_same_assignment_twice()
    {
        // Create teacher, course, and assignment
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

        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        // Create and enroll student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $token = $student->createToken('auth_token')->plainTextToken;

        $submissionData = [
            'content' => 'First submission.',
        ];

        // First submission should succeed
        $response1 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response1->assertStatus(201);

        // Second submission should fail
        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/assignments/{$assignment->id}/submissions", $submissionData);

        $response2->assertStatus(409)
                 ->assertJson([
                     'message' => 'You have already submitted this assignment',
                 ]);
    }
}