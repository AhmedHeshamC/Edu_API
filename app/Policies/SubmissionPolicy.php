<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SubmissionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Submission $submission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, $assignmentId): bool
    {
        // Find the assignment manually
        $assignment = Assignment::find($assignmentId);
        if (!$assignment) {
            return false;
        }

        // Only students can submit assignments
        if (!$user->hasRole('student') && !$user->hasRole('admin')) {
            return false;
        }

        // Admins who are enrolled can submit
        if ($user->hasRole('admin')) {
            return $assignment->course->students()->where('user_id', $user->id)->exists();
        }

        // Students must be enrolled in the course
        return $assignment->course->students()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Submission $submission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Submission $submission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Submission $submission): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Submission $submission): bool
    {
        return false;
    }
}
