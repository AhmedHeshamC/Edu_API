<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Grade;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GradeTest extends TestCase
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
     * Test that a grade belongs to a submission.
     *
     * @return void
     */
    public function test_grade_belongs_to_a_submission()
    {
        // Create teacher, course, assignment, and submission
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

        $grade = Grade::create([
            'score' => 85,
            'feedback' => 'Good work on the assignment.',
            'submission_id' => $submission->id,
        ]);

        $this->assertInstanceOf(Submission::class, $grade->submission);
        $this->assertEquals($submission->id, $grade->submission->id);
        $this->assertEquals('This is my assignment submission.', $grade->submission->content);
    }

    /**
     * Test that a grade can be created with proper data.
     *
     * @return void
     */
    public function test_grade_can_be_created()
    {
        // Create teacher, course, assignment, and submission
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

        $grade = Grade::create([
            'score' => 92,
            'feedback' => 'Excellent work! Well-structured code and good documentation.',
            'graded_by' => $teacher->id,
            'submission_id' => $submission->id,
        ]);

        $this->assertInstanceOf(Grade::class, $grade);
        $this->assertEquals(92, $grade->score);
        $this->assertEquals('Excellent work! Well-structured code and good documentation.', $grade->feedback);
        $this->assertEquals($teacher->id, $grade->graded_by);
        $this->assertEquals($submission->id, $grade->submission_id);
    }

    /**
     * Test that a submission can only have one grade (one-to-one relationship).
     *
     * @return void
     */
    public function test_submission_can_only_have_one_grade()
    {
        // Create teacher, course, assignment, and submission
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

        $grade = Grade::create([
            'score' => 88,
            'feedback' => 'Good work.',
            'graded_by' => $teacher->id,
            'submission_id' => $submission->id,
        ]);

        $this->assertInstanceOf(Grade::class, $submission->grade);
        $this->assertEquals($grade->id, $submission->grade->id);
        $this->assertEquals(88, $submission->grade->score);
    }

    /**
     * Test that a grade belongs to a grader (teacher).
     *
     * @return void
     */
    public function test_grade_belongs_to_a_grader()
    {
        // Create teacher, course, assignment, and submission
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

        $grade = Grade::create([
            'score' => 95,
            'feedback' => 'Outstanding work!',
            'graded_by' => $teacher->id,
            'submission_id' => $submission->id,
        ]);

        $this->assertInstanceOf(User::class, $grade->grader);
        $this->assertEquals($teacher->id, $grade->grader->id);
        $this->assertEquals('Teacher User', $grade->grader->name);
    }
}