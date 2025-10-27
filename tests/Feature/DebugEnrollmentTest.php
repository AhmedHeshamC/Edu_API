<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class DebugEnrollmentTest extends TestCase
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
     * Debug enrollment to isolate the issue.
     *
     * @return void
     */
    public function test_debug_enrollment()
    {
        // 1. Create Teacher
        $teacher = User::create([
            'name' => 'Debug Teacher',
            'email' => 'teacher@debug.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        // 2. Teacher creates course
        $teacherToken = $teacher->createToken('auth_token')->plainTextToken;

        $courseResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson('/api/v1/courses', [
            'title' => 'Debug Test Course',
            'description' => 'Debug course for testing',
        ]);

        $courseResponse->assertStatus(201);
        $courseId = $courseResponse->json('id');

        // 3. Create Student
        $student = User::create([
            'name' => 'Debug Student',
            'email' => 'student@debug.com',
            'password' => 'password123',
        ]);
        // Assign both web and sanctum guard roles for testing
        $webRole = \Spatie\Permission\Models\Role::where('name', 'student')
                                                ->where('guard_name', 'web')
                                                ->first();
        $sanctumRole = \Spatie\Permission\Models\Role::where('name', 'student')
                                                     ->where('guard_name', 'sanctum')
                                                     ->first();

        if ($webRole) {
            $student->assignRole($webRole);
        }
        if ($sanctumRole) {
            $student->assignRole($sanctumRole);
        }

        // Debug: Check if student has the role
        dump([
            'hasRole(student)' => $student->hasRole('student'),
            'hasRole(student, web)' => $student->hasRole('student', 'web'),
            'hasRole(student, sanctum)' => $student->hasRole('student', 'sanctum'),
            'all_roles' => $student->roles->pluck('name', 'guard_name'),
        ]);

        // 4. Student attempts to enroll
        $studentToken = $student->createToken('auth_token')->plainTextToken;

        // Debug: Check the token
        dump([
            'student_token' => $studentToken,
            'student_id' => $student->id,
        ]);

        // Clear any existing authentication and act as the student
        $this->actingAs($student);

        $enrollResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/courses/{$courseId}/enroll");

        // Debug: Show response details and check authenticated user
        $authenticatedUser = auth()->user();
        dump([
            'status' => $enrollResponse->status(),
            'content' => $enrollResponse->json(),
            'student_id' => $student->id,
            'course_id' => $courseId,
            'teacher_id' => $courseResponse->json('teacher_id'),
            'student_roles' => $student->roles->pluck('name'),
            'authenticated_user_id' => $authenticatedUser ? $authenticatedUser->id : 'null',
            'authenticated_user_email' => $authenticatedUser ? $authenticatedUser->email : 'null',
            'same_user' => $authenticatedUser && $authenticatedUser->id === $student->id,
        ]);

        $enrollResponse->assertStatus(200);
    }
}