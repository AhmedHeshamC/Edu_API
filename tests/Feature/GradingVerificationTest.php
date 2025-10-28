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

class GradingVerificationTest extends TestCase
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
     * Test that grading functionality works correctly in real scenarios
     */
    public function test_real_grading_workflow()
    {
        // Create teacher, course, and assignment
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@grading.com',
            'password' => 'password123',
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

        // Create student and submission
        $student = User::create([
            'name' => 'Test Student',
            'email' => 'student@grading.com',
            'password' => 'password123',
        ]);
        $student->assignRole('student');

        $course->students()->attach($student->id);

        $submission = Submission::create([
            'content' => 'Test submission content',
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // Test 1: Teacher can view submissions
        $this->actingAs($teacher)
            ->getJson("/api/v1/assignments/{$assignment->id}/submissions")
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'content',
                    'assignment_id',
                    'student_id',
                    'student' => ['id', 'name', 'email'],
                    'created_at',
                    'updated_at',
                    'grade'
                ]
            ]);

        // Test 2: Teacher can grade submission
        $this->actingAs($teacher)
            ->postJson("/api/v1/submissions/{$submission->id}/grade", [
                'score' => 85,
                'feedback' => 'Good work!',
            ])
            ->assertStatus(201)
            ->assertJsonStructure(['id', 'score', 'feedback', 'graded_by', 'submission_id']);

        // Test 3: Verify grade exists in database
        $this->assertDatabaseHas('grades', [
            'submission_id' => $submission->id,
            'score' => 85,
            'feedback' => 'Good work!',
            'graded_by' => $teacher->id,
        ]);

        // Test 4: Teacher can view graded submissions
        $response = $this->actingAs($teacher)
            ->getJson("/api/v1/assignments/{$assignment->id}/submissions")
            ->assertStatus(200);

        $gradedSubmissions = collect($response->json())->filter(function ($submission) {
            return !is_null($submission['grade']);
        });

        $this->assertEquals(1, $gradedSubmissions->count(), 'Should have 1 graded submission');

        $gradedSubmission = $gradedSubmissions->first();
        $this->assertEquals(85, $gradedSubmission['grade']['score']);
        $this->assertEquals('Good work!', $gradedSubmission['grade']['feedback']);
        $this->assertEquals($teacher->id, $gradedSubmission['grade']['graded_by']);

        // Test 5: Student can view their own grade
        $this->actingAs($student)
            ->getJson("/api/v1/assignments/{$assignment->id}/submissions")
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'content',
                    'assignment_id',
                    'student_id',
                    'student' => ['id', 'name', 'email'],
                    'created_at',
                    'updated_at',
                    'grade' => ['id', 'score', 'feedback', 'graded_by']
                ]
            ]);

        // Test 6: Student cannot grade submissions
        $this->actingAs($student)
            ->postJson("/api/v1/submissions/{$submission->id}/grade", [
                'score' => 95,
                'feedback' => 'Self-grading attempt',
            ])
            ->assertStatus(403);

        echo "\n✅ All grading functionality works correctly in real usage!\n";
    }
}