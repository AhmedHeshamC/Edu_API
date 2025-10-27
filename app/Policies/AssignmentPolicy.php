<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AssignmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Any authenticated user can view assignments
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Assignment $assignment): bool
    {
        // Users can view assignments if they're enrolled in the course or are the teacher
        return $assignment->course->teacher_id === $user->id ||
               $assignment->course->students()->where('user_id', $user->id)->exists() ||
               $user->hasRole('admin');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Course $course): bool
    {
        // Teachers can create assignments for their own courses
        // Admins can create assignments for any course
        return $course->teacher_id === $user->id || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Assignment $assignment): bool
    {
        // Only the course teacher or admin can update assignments
        return $assignment->course->teacher_id === $user->id || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Assignment $assignment): bool
    {
        // Only the course teacher or admin can delete assignments
        return $assignment->course->teacher_id === $user->id || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view submissions for the assignment.
     */
    public function viewSubmissions(User $user, $assignment): bool
    {
        // Handle both Assignment objects and assignment IDs
        if (is_numeric($assignment)) {
            $assignment = Assignment::find($assignment);
            if (!$assignment) {
                return false;
            }
        }

        // Only the course teacher or admin can view all submissions
        return $assignment->course->teacher_id === $user->id || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('admin');
    }
}