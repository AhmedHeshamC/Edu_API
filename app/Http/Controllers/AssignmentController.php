<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Grade;
use App\Http\Resources\AssignmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AssignmentController extends Controller
{
    /**
     * Store a newly created assignment in storage.
     *
     * @param Request $request
     * @param Course $course
     * @return JsonResponse
     */
    public function store(Request $request, $courseId): JsonResponse
    {
        $course = Course::findOrFail($courseId);
        $user = auth()->user();

        // Authorization check: Only teachers who own the course or admins can create assignments
        if ($course->teacher_id !== $user->id && !$user->hasRole('admin')) {
            return response()->json([
                'message' => 'Unauthorized to create assignments for this course',
            ], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'due_date' => ['required', 'date', 'after:now'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $assignment = Assignment::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'],
            'max_score' => $validated['max_score'],
            'course_id' => $course->id,
        ]);

        return response()->json(new AssignmentResource($assignment), 201);
    }

    /**
     * Display all submissions for a specific assignment.
     *
     * @param $assignmentId
     * @return JsonResponse
     */
    public function submissions($assignmentId): JsonResponse
    {
        $assignment = Assignment::findOrFail($assignmentId);
        $user = auth()->user();

        // Authorization check: Only the course teacher or admin can view submissions
        if ($assignment->course->teacher_id !== $user->id && !$user->hasRole('admin')) {
            return response()->json([
                'message' => 'Unauthorized to view submissions for this assignment',
            ], 403);
        }

        $submissions = Submission::where('assignment_id', $assignment->id)
            ->with(['student:id,name,email', 'grade:id,score,feedback,graded_by'])
            ->get()
            ->map(function ($submission) {
                $submissionData = [
                    'id' => $submission->id,
                    'content' => $submission->content,
                    'assignment_id' => $submission->assignment_id,
                    'student_id' => $submission->student_id,
                    'student' => $submission->student,
                    'created_at' => $submission->created_at,
                    'updated_at' => $submission->updated_at,
                ];

                // Load grade with fallback
                $grade = $submission->grade;
                if (!$grade && $submission->id) {
                    $grade = Grade::where('submission_id', $submission->id)->first();
                }

                $submissionData['grade'] = $grade ? [
                    'id' => $grade->id,
                    'score' => $grade->score,
                    'feedback' => $grade->feedback,
                    'graded_by' => $grade->graded_by,
                ] : null;

                return $submissionData;
            });

        return response()->json($submissions);
    }
}
