<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Models\Grade;
use App\Http\Resources\GradeResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GradingController extends Controller
{
    /**
     * Store a newly created grade in storage.
     *
     * @param Request $request
     * @param $submissionId
     * @return JsonResponse
     */
    public function store(Request $request, $submissionId): JsonResponse
    {
        $submission = Submission::findOrFail($submissionId);
        $user = auth()->user();

        // Authorization check: Only teachers who own the course or admins can grade
        if (!$user->hasRole('admin') &&
            (!$user->hasRole('teacher') || $submission->assignment->course->teacher_id !== $user->id)) {
            return response()->json([
                'message' => 'Unauthorized to grade this submission',
            ], 403);
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:' . $submission->assignment->max_score],
            'feedback' => ['required', 'string', 'min:1'], // Feedback is required and cannot be empty
        ]);

        // Check if submission already has a grade
        $existingGrade = Grade::where('submission_id', $submission->id)->first();
        if ($existingGrade) {
            return response()->json([
                'message' => 'This submission has already been graded',
            ], 409);
        }

        $grade = Grade::create([
            'score' => $validated['score'],
            'feedback' => $validated['feedback'] ?? null,
            'submission_id' => $submission->id,
            'graded_by' => $request->user()->id,
        ]);

        return response()->json(new GradeResource($grade), 201);
    }
}
