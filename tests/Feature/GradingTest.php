<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class GradingTest extends TestCase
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
     * Test that a course teacher can grade a submission.
     *
     * @return void
     */
    public function test_course_teacher_can_grade_submission()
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

        // Create student and enroll them
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        // Create submission
        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $gradeData = [
            'score' => 85,
            'feedback' => 'Good work, but could improve on structure.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'score',
                     'feedback',
                     'submission_id',
                     'graded_by',
                     'created_at',
                     'updated_at',
                 ]);

        $this->assertDatabaseHas('grades', [
            'score' => 85,
            'feedback' => 'Good work, but could improve on structure.',
            'submission_id' => $submission->id,
            'graded_by' => $teacher->id,
        ]);
    }

    /**
     * Test that a different teacher cannot grade a submission.
     *
     * @return void
     */
    public function test_different_teacher_cannot_grade_submission()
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

        // Create student and enroll them
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        // Create submission
        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // Create different teacher
        $differentTeacher = User::create([
            'name' => 'Different Teacher',
            'email' => 'different@example.com',
            'password' => 'password',
        ]);
        $differentTeacher->assignRole('teacher');

        $token = $differentTeacher->createToken('auth_token')->plainTextToken;

        $gradeData = [
            'score' => 85,
            'feedback' => 'Good work, but could improve on structure.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('grades', [
            'score' => 85,
            'submission_id' => $submission->id,
            'graded_by' => $differentTeacher->id,
        ]);
    }

    /**
     * Test that an admin can grade any submission.
     *
     * @return void
     */
    public function test_admin_can_grade_any_submission()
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

        // Create student and enroll them
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        // Create submission
        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // Create admin
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $admin->assignRole('admin');

        $token = $admin->createToken('auth_token')->plainTextToken;

        $gradeData = [
            'score' => 90,
            'feedback' => 'Excellent work!',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('grades', [
            'score' => 90,
            'feedback' => 'Excellent work!',
            'submission_id' => $submission->id,
            'graded_by' => $admin->id,
        ]);
    }

    /**
     * Test that a student cannot grade a submission.
     *
     * @return void
     */
    public function test_student_cannot_grade_submission()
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

        // Create student and enroll them
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        // Create submission
        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $token = $student->createToken('auth_token')->plainTextToken;

        $gradeData = [
            'score' => 100,
            'feedback' => 'Perfect work!',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('grades', [
            'score' => 100,
            'submission_id' => $submission->id,
            'graded_by' => $student->id,
        ]);
    }

    /**
     * Test that an unauthenticated user cannot grade a submission.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_grade_submission()
    {
        // Create teacher, course, assignment, student, and submission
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

        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $gradeData = [
            'score' => 85,
            'feedback' => 'Good work.',
        ];

        $response = $this->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response->assertStatus(401);

        $this->assertDatabaseMissing('grades', [
            'score' => 85,
            'submission_id' => $submission->id,
        ]);
    }

    /**
     * Test that grading fails with invalid data.
     *
     * @return void
     */
    public function test_grading_fails_with_invalid_data()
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

        // Create student and enroll them
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        // Create submission
        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $invalidData = [
            'score' => '', // Empty score
            'feedback' => '',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['score']);
    }

    /**
     * Test that grading fails for non-existent submission.
     *
     * @return void
     */
    public function test_grading_fails_for_non_existent_submission()
    {
        // Create teacher
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $gradeData = [
            'score' => 85,
            'feedback' => 'Good work.',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/999/grade", $gradeData);

        $response->assertStatus(404);
    }

    /**
     * Test that a submission cannot be graded twice.
     *
     * @return void
     */
    public function test_submission_cannot_be_graded_twice()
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

        // Create student and enroll them
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        // Create submission
        $submission = Submission::create([
            'content' => 'Student submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $gradeData = [
            'score' => 85,
            'feedback' => 'Good work.',
        ];

        // First grading should succeed
        $response1 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response1->assertStatus(201);

        // Second grading should fail
        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/v1/submissions/{$submission->id}/grade", $gradeData);

        $response2->assertStatus(409)
                 ->assertJson([
                     'message' => 'This submission has already been graded',
                 ]);
    }
}