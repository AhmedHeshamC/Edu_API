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
        $perPage = request('per_page', $perPage);
        $page = request('page', 1);
        $cacheKey = "courses.page.{$page}.per_page.{$perPage}";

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
        // Clear common cache keys for different per_page values
        $perPageValues = [10, 15, 20, 25, 50];
        $currentPage = request('page', 1);

        foreach ($perPageValues as $perPage) {
            Cache::forget("courses.page.{$currentPage}.per_page.{$perPage}");
        }
    }
}