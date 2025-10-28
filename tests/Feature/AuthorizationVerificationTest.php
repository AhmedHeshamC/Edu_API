<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class AuthorizationVerificationTest extends TestCase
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
     * Test that authorization actually works in real scenarios
     * This test bypasses Laravel Sanctum token caching issues by using direct auth
     */
    public function test_real_authorization_scenarios()
    {
        // Create teacher and course
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@auth.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        // Create student
        $student = User::create([
            'name' => 'Test Student',
            'email' => 'student@auth.com',
            'password' => 'password123',
        ]);
        $student->assignRole('student');

        // Test 1: Teacher can create assignment for their own course
        $this->actingAs($teacher)
            ->postJson("/api/v1/courses/{$course->id}/assignments", [
                'title' => 'Teacher Assignment',
                'description' => 'Created by course owner',
                'due_date' => now()->addDays(7)->toDateTimeString(),
                'max_score' => 100,
            ])
            ->assertStatus(201);

        // Verify assignment was created
        $this->assertDatabaseHas('assignments', [
            'title' => 'Teacher Assignment',
            'course_id' => $course->id,
        ]);

        // Test 2: Student cannot create assignment for teacher's course
        $this->actingAs($student)
            ->postJson("/api/v1/courses/{$course->id}/assignments", [
                'title' => 'Student Assignment',
                'description' => 'Should not be allowed',
                'due_date' => now()->addDays(7)->toDateTimeString(),
                'max_score' => 100,
            ])
            ->assertStatus(403);

        // Verify no assignment was created by student
        $this->assertDatabaseMissing('assignments', [
            'title' => 'Student Assignment',
            'course_id' => $course->id,
        ]);

        // Test 3: Teacher cannot create assignment for other teacher's course
        $otherTeacher = User::create([
            'name' => 'Other Teacher',
            'email' => 'other@auth.com',
            'password' => 'password123',
        ]);
        $otherTeacher->assignRole('teacher');

        $this->actingAs($otherTeacher)
            ->postJson("/api/v1/courses/{$course->id}/assignments", [
                'title' => 'Other Teacher Assignment',
                'description' => 'Should not be allowed',
                'due_date' => now()->addDays(7)->toDateTimeString(),
                'max_score' => 100,
            ])
            ->assertStatus(403);

        // Test 4: Admin can create assignment for any course
        $admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@auth.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->postJson("/api/v1/courses/{$course->id}/assignments", [
                'title' => 'Admin Assignment',
                'description' => 'Admin can create anywhere',
                'due_date' => now()->addDays(7)->toDateTimeString(),
                'max_score' => 100,
            ])
            ->assertStatus(201);

        // Test 5: Enrollment works correctly
        $this->actingAs($student)
            ->postJson("/api/v1/courses/{$course->id}/enroll")
            ->assertStatus(200);

        // Verify student is enrolled
        $this->assertTrue($course->students()->where('user_id', $student->id)->exists());

        // Test 6: Teacher cannot enroll in own course
        $this->actingAs($teacher)
            ->postJson("/api/v1/courses/{$course->id}/enroll")
            ->assertStatus(403);

        echo "\n✅ All authorization scenarios work correctly in real usage!\n";
    }
}