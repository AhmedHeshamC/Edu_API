<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Grade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class ViewSubmissionsTest extends TestCase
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
     * Test that a course teacher can view all submissions for their assignment.
     *
     * @return void
     */
    public function test_course_teacher_can_view_assignment_submissions()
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

        // Create students and enroll them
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

        $course->students()->attach([$student1->id, $student2->id]);

        // Create submissions
        $submission1 = Submission::create([
            'content' => 'Student 1 submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student1->id,
        ]);

        $submission2 = Submission::create([
            'content' => 'Student 2 submission content.',
            'assignment_id' => $assignment->id,
            'student_id' => $student2->id,
        ]);

        // Create grade for one submission
        $grade = Grade::create([
            'score' => 85,
            'feedback' => 'Good work!',
            'submission_id' => $submission1->id,
            'graded_by' => $teacher->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(200)
                 ->assertJsonCount(2);
    }

    /**
     * Test that a different teacher cannot view submissions for an assignment they don't own.
     *
     * @return void
     */
    public function test_different_teacher_cannot_view_assignment_submissions()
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

        // Create different teacher
        $differentTeacher = User::create([
            'name' => 'Different Teacher',
            'email' => 'different@example.com',
            'password' => 'password',
        ]);
        $differentTeacher->assignRole('teacher');

        $token = $differentTeacher->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(403);
    }

    /**
     * Test that an admin can view submissions for any assignment.
     *
     * @return void
     */
    public function test_admin_can_view_any_assignment_submissions()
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

        // Create student and submission
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        Submission::create([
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

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(200)
                 ->assertJsonCount(1);
    }

    /**
     * Test that a student cannot view submissions for an assignment.
     *
     * @return void
     */
    public function test_student_cannot_view_assignment_submissions()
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

        // Create student
        $student = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $token = $student->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(403);
    }

    /**
     * Test that an unauthenticated user cannot view submissions.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_view_submissions()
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

        $response = $this->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(401);
    }

    /**
     * Test that viewing submissions fails for non-existent assignment.
     *
     * @return void
     */
    public function test_viewing_submissions_fails_for_non_existent_assignment()
    {
        // Create teacher
        $teacher = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/999/submissions");

        $response->assertStatus(404);
    }

    /**
     * Test that an empty submission list is returned for assignments with no submissions.
     *
     * @return void
     */
    public function test_empty_submissions_list_for_assignment_with_no_submissions()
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

        // Create assignment (no submissions)
        $assignment = Assignment::create([
            'title' => 'Test Assignment',
            'description' => 'Test Description',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(200)
                 ->assertJsonCount(0);
    }

    /**
     * Test that submissions are returned with student and grade information.
     *
     * @return void
     */
    public function test_submissions_include_student_and_grade_information()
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
            'name' => 'Test Student',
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

        // Create grade
        $grade = Grade::create([
            'score' => 90,
            'feedback' => 'Excellent work!',
            'submission_id' => $submission->id,
            'graded_by' => $teacher->id,
        ]);

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        $response->assertStatus(200);

        $responseData = $response->json();
        $submissionData = $responseData[0];

        // Verify basic structure
        $this->assertArrayHasKey('id', $submissionData);
        $this->assertArrayHasKey('content', $submissionData);
        $this->assertArrayHasKey('assignment_id', $submissionData);
        $this->assertArrayHasKey('student_id', $submissionData);
        $this->assertArrayHasKey('student', $submissionData);
        $this->assertArrayHasKey('grade', $submissionData);
        $this->assertArrayHasKey('created_at', $submissionData);
        $this->assertArrayHasKey('updated_at', $submissionData);

        // Verify student information is included
        $this->assertArrayHasKey('id', $submissionData['student']);
        $this->assertArrayHasKey('name', $submissionData['student']);
        $this->assertArrayHasKey('email', $submissionData['student']);
        $this->assertEquals($student->id, $submissionData['student']['id']);
        $this->assertEquals($student->name, $submissionData['student']['name']);

        // Verify grade information is included
        $this->assertNotNull($submissionData['grade']);
        $this->assertArrayHasKey('id', $submissionData['grade']);
        $this->assertArrayHasKey('score', $submissionData['grade']);
        $this->assertArrayHasKey('feedback', $submissionData['grade']);
        $this->assertArrayHasKey('graded_by', $submissionData['grade']);
        $this->assertEquals($grade->id, $submissionData['grade']['id']);
        $this->assertEquals(90, $submissionData['grade']['score']);
        $this->assertEquals('Excellent work!', $submissionData['grade']['feedback']);
    }
}