<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Grade;

class SubmissionWithDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'assignment_id' => $this->assignment_id,
            'student_id' => $this->student_id,
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student->id,
                    'name' => $this->student->name,
                    'email' => $this->student->email,
                ];
            }),
            'grade' => $this->whenLoaded('grade', function () {
                // Try to get grade first from relationship, then fallback to direct query
                $grade = $this->grade;
                if (!$grade && $this->id) {
                    $grade = Grade::where('submission_id', $this->id)->first();
                }

                return $grade ? [
                    'id' => $grade->id,
                    'score' => $grade->score,
                    'feedback' => $grade->feedback,
                    'graded_by' => $grade->graded_by,
                ] : null;
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
