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
     * @param Submission $submission
     * @return JsonResponse
     */
    public function store(Request $request, Submission $submission): JsonResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:' . $submission->assignment->max_score],
            'feedback' => ['nullable', 'string'],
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
