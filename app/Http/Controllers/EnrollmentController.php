<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EnrollmentController extends Controller
{
    /**
     * Enroll a student in a course.
     *
     * @param $courseId
     * @return JsonResponse
     */
    public function enroll($courseId): JsonResponse
    {
        $course = Course::findOrFail($courseId);
        $user = auth()->user();

        // Check if user is the teacher of the course
        if ($course->teacher_id === $user->id) {
            return response()->json([
                'message' => 'Teachers cannot enroll in their own courses',
            ], 403);
        }

        // Check if user is already enrolled
        if ($course->students()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Already enrolled in this course',
            ], 409);
        }

        // Enroll the student
        $course->students()->attach($user->id);

        return response()->json([
            'message' => 'Successfully enrolled in the course',
        ], 200);
    }
}
