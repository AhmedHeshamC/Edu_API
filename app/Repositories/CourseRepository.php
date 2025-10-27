<?php

namespace App\Repositories;

use App\Models\Course;
use Illuminate\Support\Facades\Cache;

class CourseRepository
{
    /**
     * Get paginated courses with caching.
     *
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPaginatedCourses($perPage = 10)
    {
        $page = request('page', 1);
        $cacheKey = "courses.page.{$page}";

        return Cache::remember($cacheKey, 3600, function () use ($perPage) {
            return Course::with('teacher')->paginate($perPage);
        });
    }

    /**
     * Clear courses cache.
     *
     * @return void
     */
    public function clearCoursesCache()
    {
        // Clear the first page cache
        Cache::forget('courses.page.1');

        // Clear current page cache if different
        $currentPage = request('page', 1);
        if ($currentPage != 1) {
            Cache::forget("courses.page.{$currentPage}");
        }
    }
}