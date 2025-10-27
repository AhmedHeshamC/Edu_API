<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles for testing
        $roles = ['teacher', 'student', 'admin'];
        foreach ($roles as $role) {
            \Spatie\Permission\Models\Role::create(['name' => $role, 'guard_name' => 'web']);
            \Spatie\Permission\Models\Role::create(['name' => $role, 'guard_name' => 'sanctum']);
        }
    }

    /**
     * Test that an assignment belongs to a course.
     *
     * @return void
     */
    public function test_assignment_belongs_to_a_course()
    {
        // Create a teacher and course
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
            'description' => 'Test Assignment Description',
            'due_date' => now()->addWeek(),
            'course_id' => $course->id,
        ]);

        $this->assertInstanceOf(Course::class, $assignment->course);
        $this->assertEquals($course->id, $assignment->course->id);
        $this->assertEquals('Test Course', $assignment->course->title);
    }

    /**
     * Test that an assignment can be created with proper data.
     *
     * @return void
     */
    public function test_assignment_can_be_created()
    {
        // Create a teacher and course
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
            'title' => 'Programming Assignment',
            'description' => 'Create a REST API using Laravel',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        $this->assertInstanceOf(Assignment::class, $assignment);
        $this->assertEquals('Programming Assignment', $assignment->title);
        $this->assertEquals('Create a REST API using Laravel', $assignment->description);
        $this->assertEquals(100, $assignment->max_score);
        $this->assertEquals($course->id, $assignment->course_id);
    }

    /**
     * Test that a course can have multiple assignments.
     *
     * @return void
     */
    public function test_course_can_have_multiple_assignments()
    {
        // Create a teacher and course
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

        $assignment1 = Assignment::create([
            'title' => 'Assignment 1',
            'description' => 'Description 1',
            'due_date' => now()->addWeek(),
            'course_id' => $course->id,
        ]);

        $assignment2 = Assignment::create([
            'title' => 'Assignment 2',
            'description' => 'Description 2',
            'due_date' => now()->addWeeks(2),
            'course_id' => $course->id,
        ]);

        $this->assertCount(2, $course->assignments);
        $this->assertTrue($course->assignments->contains($assignment1));
        $this->assertTrue($course->assignments->contains($assignment2));
    }
}