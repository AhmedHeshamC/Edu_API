<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;
use App\Policies\AssignmentPolicy;
use App\Policies\CoursePolicy;
use App\Policies\GradePolicy;
use App\Policies\SubmissionPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Assignment::class => AssignmentPolicy::class,
        Course::class => CoursePolicy::class,
        Submission::class => SubmissionPolicy::class,
        Grade::class => GradePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define gate for assignment submission
        Gate::define('submit-assignment', function (User $user, Assignment $assignment) {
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
        });

        // Define gate for grading submissions
        Gate::define('grade-submission', function (User $user, Submission $submission) {
            // Teachers can grade submissions for their own courses
            if ($user->hasRole('teacher')) {
                return $submission->assignment->course->teacher_id === $user->id;
            }

            // Admins can grade any submission
            return $user->hasRole('admin');
        });

        // Define gate for viewing assignment submissions
        Gate::define('view-submissions', function (User $user, Assignment $assignment) {
            // Teachers can view submissions for their own assignments
            if ($user->hasRole('teacher')) {
                return $assignment->course->teacher_id === $user->id;
            }

            // Admins can view submissions for any assignment
            return $user->hasRole('admin');
        });

        // Define gate for creating assignments
        Gate::define('createAssignment', function (User $user, $course) {
            // Handle if course ID is passed instead of Course object
            if (is_string($course) || is_numeric($course)) {
                $course = Course::findOrFail($course);
            }

            // Check if user has teacher role - check all guards
            $hasTeacherRole = $user->hasRole('teacher') ||
                               $user->hasRole('teacher', 'web') ||
                               $user->hasRole('teacher', 'sanctum');

            // Teachers can create assignments for their own courses
            if ($hasTeacherRole) {
                return $course->teacher_id === $user->id;
            }

            // Check if user has admin role - check all guards
            $hasAdminRole = $user->hasRole('admin') ||
                           $user->hasRole('admin', 'web') ||
                           $user->hasRole('admin', 'sanctum');

            // Admins can create assignments for any course
            return $hasAdminRole;
        });

        // Define gate for enrolling in courses
        Gate::define('enroll', function (User $user, $course) {
            // Handle if course ID is passed instead of Course object
            if (is_string($course) || is_numeric($course)) {
                $course = Course::findOrFail($course);
            }

            // Check if user has student role - check all guards
            $hasStudentRole = $user->hasRole('student') ||
                              $user->hasRole('student', 'web') ||
                              $user->hasRole('student', 'sanctum');

            // Students can enroll in courses (but not their own courses)
            if ($hasStudentRole) {
                return $course->teacher_id !== $user->id;
            }

            // Check if user has admin role - check all guards
            $hasAdminRole = $user->hasRole('admin') ||
                           $user->hasRole('admin', 'web') ||
                           $user->hasRole('admin', 'sanctum');

            // Admins can enroll in any course
            return $hasAdminRole;
        });

        // Define gate for viewing assignment submissions
        Gate::define('view-submissions', function (User $user, $assignment) {
            // Handle if assignment ID is passed instead of Assignment object
            if (is_string($assignment) || is_numeric($assignment)) {
                $assignment = Assignment::findOrFail($assignment);
            }

            // Teachers can view submissions for their own assignments
            if ($user->hasRole('teacher') || $user->hasRole('teacher', 'web') || $user->hasRole('teacher', 'sanctum')) {
                return $assignment->course->teacher_id === $user->id;
            }

            // Admins can view submissions for any assignment
            return $user->hasRole('admin') || $user->hasRole('admin', 'web') || $user->hasRole('admin', 'sanctum');
        });

        // Define gate for submitting assignments
        Gate::define('submit-assignment', function (User $user, $assignment) {
            // Handle if assignment ID is passed instead of Assignment object
            if (is_string($assignment) || is_numeric($assignment)) {
                $assignment = Assignment::findOrFail($assignment);
            }

            // Students can submit assignments
            if ($user->hasRole('student') || $user->hasRole('student', 'web') || $user->hasRole('student', 'sanctum')) {
                return $assignment->course->students()->where('user_id', $user->id)->exists();
            }

            // Admins can submit assignments if enrolled
            return $user->hasRole('admin') || $user->hasRole('admin', 'web') || $user->hasRole('admin', 'sanctum');
        });

        // Define gate for grading submissions
        Gate::define('grade-submission', function (User $user, $submission) {
            // Handle if submission ID is passed instead of Submission object
            if (is_string($submission) || is_numeric($submission)) {
                $submission = Submission::findOrFail($submission);
            }

            // Teachers can grade submissions for their courses
            if ($user->hasRole('teacher') || $user->hasRole('teacher', 'web') || $user->hasRole('teacher', 'sanctum')) {
                return $submission->assignment->course->teacher_id === $user->id;
            }

            // Admins can grade any submission
            return $user->hasRole('admin') || $user->hasRole('admin', 'web') || $user->hasRole('admin', 'sanctum');
        });

        // Implicitly grant "Super Admin" role all permissions
        // This works in the app by using gate-related functions like auth()->user->can()
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });
    }
}
