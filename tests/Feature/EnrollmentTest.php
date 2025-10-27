<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class EnrollmentTest extends TestCase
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
     * Test that a student can enroll in a course.
     *
     * @return void
     */
    public function test_student_can_enroll_in_a_course()
    {
        // Create a teacher and a course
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

        // Create a student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        // Enroll student in the course
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Successfully enrolled in the course',
                 ]);

        // Verify the enrollment exists in the database
        $this->assertDatabaseHas('course_user', [
            'course_id' => $course->id,
            'user_id' => $student->id,
        ]);

        // Verify the student is enrolled in the course
        $this->assertTrue($course->students->contains($student));
        $this->assertTrue($student->enrolledCourses->contains($course));
    }

    /**
     * Test that a teacher cannot enroll in their own course.
     *
     * @return void
     */
    public function test_teacher_cannot_enroll_in_own_course()
    {
        // Create a teacher and their course
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Teacher Course',
            'description' => 'Teacher Description',
            'teacher_id' => $teacher->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        // Try to enroll teacher in their own course
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $response->assertStatus(403);

        // Verify no enrollment exists in the database
        $this->assertDatabaseMissing('course_user', [
            'course_id' => $course->id,
            'user_id' => $teacher->id,
        ]);
    }

    /**
     * Test that a student cannot enroll in a non-existent course.
     *
     * @return void
     */
    public function test_student_cannot_enroll_in_non_existent_course()
    {
        // Create a student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        // Try to enroll in a non-existent course
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/999/enroll");

        $response->assertStatus(404);
    }

    /**
     * Test that an unauthenticated user cannot enroll in a course.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_enroll_in_a_course()
    {
        // Create a course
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

        // Try to enroll without authentication
        $response = $this->postJson("/api/v1/courses/{$course->id}/enroll");

        $response->assertStatus(401);
    }

    /**
     * Test that a student cannot enroll in the same course twice.
     *
     * @return void
     */
    public function test_student_cannot_enroll_in_same_course_twice()
    {
        // Create a teacher and a course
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

        // Create a student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        // First enrollment should succeed
        $response1 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $response1->assertStatus(200);

        // Second enrollment should fail
        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        $response2->assertStatus(409)
                 ->assertJson([
                     'message' => 'Already enrolled in this course',
                 ]);
    }
}