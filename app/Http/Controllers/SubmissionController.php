<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Submission;
use App\Http\Resources\SubmissionResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class SubmissionController extends Controller
{
    /**
     * Store a newly created submission in storage.
     *
     * @param Request $request
     * @param Assignment $assignment
     * @return JsonResponse
     */
    public function store(Request $request, $assignmentId): JsonResponse
    {
        // Manually find the assignment to avoid route model binding issues
        $assignment = Assignment::findOrFail($assignmentId);

        $validated = $request->validate([
            'content' => ['required', 'string'],
        ]);

        // Check if student already submitted this assignment
        $existingSubmission = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $request->user()->id)
            ->first();

        if ($existingSubmission) {
            return response()->json([
                'message' => 'You have already submitted this assignment',
            ], 409);
        }

        $submission = Submission::create([
            'content' => $validated['content'],
            'assignment_id' => $assignment->id,
            'student_id' => $request->user()->id,
        ]);

        return response()->json(new SubmissionResource($submission), 201);
    }
}
