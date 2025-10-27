<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SubmissionTest extends TestCase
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
     * Test that a submission belongs to an assignment.
     *
     * @return void
     */
    public function test_submission_belongs_to_an_assignment()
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
            'due_date' => now()->addWeek(),
            'course_id' => $course->id,
        ]);

        // Create student and submission
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $submission = Submission::create([
            'content' => 'This is my assignment submission.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $this->assertInstanceOf(Assignment::class, $submission->assignment);
        $this->assertEquals($assignment->id, $submission->assignment->id);
        $this->assertEquals('Test Assignment', $submission->assignment->title);
    }

    /**
     * Test that a submission belongs to a student (user).
     *
     * @return void
     */
    public function test_submission_belongs_to_a_student()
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
            'due_date' => now()->addWeek(),
            'course_id' => $course->id,
        ]);

        // Create student and submission
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $submission = Submission::create([
            'content' => 'This is my assignment submission.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $this->assertInstanceOf(User::class, $submission->student);
        $this->assertEquals($student->id, $submission->student->id);
        $this->assertEquals('Student User', $submission->student->name);
    }

    /**
     * Test that an assignment can have multiple submissions.
     *
     * @return void
     */
    public function test_assignment_can_have_multiple_submissions()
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
            'due_date' => now()->addWeek(),
            'course_id' => $course->id,
        ]);

        // Create multiple students
        $student1 = User::create([
            'name' => 'Student 1',
            'email' => 'student1@example.com',
            'password' => 'password',
        ]);
        $student1->assignRole('student');

        $student2 = User::create([
            'name' => 'Student 2',
            'email' => 'student2@example.com',
            'password' => 'password',
        ]);
        $student2->assignRole('student');

        // Create submissions
        $submission1 = Submission::create([
            'content' => 'Submission 1',
            'assignment_id' => $assignment->id,
            'student_id' => $student1->id,
        ]);

        $submission2 = Submission::create([
            'content' => 'Submission 2',
            'assignment_id' => $assignment->id,
            'student_id' => $student2->id,
        ]);

        $this->assertCount(2, $assignment->submissions);
        $this->assertTrue($assignment->submissions->contains($submission1));
        $this->assertTrue($assignment->submissions->contains($submission2));
    }

    /**
     * Test that a student can submit to multiple assignments.
     *
     * @return void
     */
    public function test_student_can_submit_to_multiple_assignments()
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

        // Create multiple assignments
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

        // Create student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        // Create submissions
        $submission1 = Submission::create([
            'content' => 'Submission for Assignment 1',
            'assignment_id' => $assignment1->id,
            'student_id' => $student->id,
        ]);

        $submission2 = Submission::create([
            'content' => 'Submission for Assignment 2',
            'assignment_id' => $assignment2->id,
            'student_id' => $student->id,
        ]);

        $this->assertCount(2, $student->submissions);
        $this->assertTrue($student->submissions->contains($submission1));
        $this->assertTrue($student->submissions->contains($submission2));
    }
}