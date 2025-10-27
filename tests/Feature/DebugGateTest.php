<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Gate;

class DebugGateTest extends TestCase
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
     * Debug the enroll gate directly.
     *
     * @return void
     */
    public function test_debug_enroll_gate()
    {
        // 1. Create Teacher
        $teacher = User::create([
            'name' => 'Debug Teacher',
            'email' => 'teacher@debug.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        // 2. Teacher creates course
        $course = Course::create([
            'title' => 'Debug Test Course',
            'description' => 'Debug course for testing',
            'teacher_id' => $teacher->id,
        ]);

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

        // Debug: Check role assignments
        dump([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'teacher_id' => $course->teacher_id,
            'hasRole(student)' => $student->hasRole('student'),
            'hasRole(student, web)' => $student->hasRole('student', 'web'),
            'hasRole(student, sanctum)' => $student->hasRole('student', 'sanctum'),
            'teacher_id_is_not_student_id' => $course->teacher_id !== $student->id,
        ]);

        // Test the gate directly
        $canEnroll = Gate::forUser($student)->allows('enroll', $course);

        dump(['can_enroll_via_gate' => $canEnroll]);

        $this->assertTrue($canEnroll, 'Student should be able to enroll in the course');
    }
}