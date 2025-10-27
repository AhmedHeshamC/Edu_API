<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class RouteModelBindingTest extends TestCase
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
     * Test that route model binding works for course assignment creation.
     *
     * @return void
     */
    public function test_course_route_model_binding_works()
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

        // Simple request to verify route model binding using enrollment route
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/courses/{$course->id}/enroll");

        // Teacher should not be able to enroll in own course, but route should exist
        $response->assertStatus(403); // Forbidden, not 404
    }
}