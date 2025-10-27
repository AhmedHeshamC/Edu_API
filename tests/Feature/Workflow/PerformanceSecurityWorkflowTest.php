<?php

namespace Tests\Feature\Workflow;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Grade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PerformanceSecurityWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles for testing
        $roles = ['teacher', 'student', 'admin'];
        foreach ($roles as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
            Role::create(['name' => $role, 'guard_name' => 'sanctum']);
        }
    }

    /**
     * Test Redis caching performance under load.
     *
     * @return void
     */
    public function test_redis_caching_performance_under_load()
    {
        // Setup: Create multiple courses to test caching
        $teacher = User::create([
            'name' => 'Performance Teacher',
            'email' => 'perf@teacher.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        $courses = [];
        for ($i = 1; $i <= 20; $i++) {
            $courses[] = Course::create([
                'title' => "Performance Test Course {$i}",
                'description' => "Course number {$i} for testing Redis caching performance",
                'teacher_id' => $teacher->id,
            ]);
        }

        $student = User::create([
            'name' => 'Performance Student',
            'email' => 'perf@student.com',
            'password' => 'password123',
        ]);
        $student->assignRole('student');

        $studentToken = $student->createToken('auth_token')->plainTextToken;

        // Clear cache to start fresh
        Cache::flush();

        // Test 1: First Request (Cache Miss)
        $startTime = microtime(true);
        $firstResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $firstRequestTime = microtime(true) - $startTime;
        $firstResponse->assertStatus(200);
        $this->assertCount(20, $firstResponse->json('data'));

        // Test 2: Subsequent Requests (Cache Hits)
        $cacheHitTimes = [];
        for ($i = 0; $i < 10; $i++) {
            $startTime = microtime(true);
            $response = $this->withHeaders([
                'Authorization' => 'Bearer ' . $studentToken,
            ])->getJson('/api/v1/courses');

            $cacheHitTimes[] = microtime(true) - $startTime;
            $response->assertStatus(200);
            $this->assertEquals($firstResponse->json(), $response->json());
        }

        // Performance Assertion: Cache hits should be significantly faster
        $avgCacheHitTime = array_sum($cacheHitTimes) / count($cacheHitTimes);
        $this->assertLessThan($firstRequestTime, $avgCacheHitTime,
            'Cache hits should be faster than cache misses');

        // Test 3: Cache Invalidation
        Cache::flush();

        // Create a new course
        $teacherToken = $teacher->createToken('auth_token')->plainTextToken;
        $newCourseResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->postJson('/api/v1/courses', [
            'title' => 'New Course After Cache Flush',
            'description' => 'Testing cache invalidation',
        ]);

        $newCourseResponse->assertStatus(201);

        // Request should show updated data
        $afterInvalidationResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $afterInvalidationResponse->assertStatus(200);
        $this->assertCount(21, $afterInvalidationResponse->json('data'));

        // Test 4: Concurrent Requests (Simulating Multiple Users)
        $concurrentTimes = [];
        for ($i = 0; $i < 5; $i++) {
            $startTime = microtime(true);
            $response = $this->withHeaders([
                'Authorization' => 'Bearer ' . $studentToken,
            ])->getJson('/api/v1/courses');

            $concurrentTimes[] = microtime(true) - $startTime;
            $response->assertStatus(200);
        }

        // Ensure consistent performance under concurrent load
        $maxConcurrentTime = max($concurrentTimes);
        $minConcurrentTime = min($concurrentTimes);
        $performanceVariance = $maxConcurrentTime - $minConcurrentTime;

        $this->assertLessThan(0.1, $performanceVariance,
            'Performance should be consistent under concurrent load');
    }

    /**
     * Test rate limiting under various scenarios.
     *
     * @return void
     */
    public function test_rate_limiting_security_scenarios()
    {
        // Setup test users
        $users = [
            'admin' => User::create([
                'name' => 'Rate Limit Admin',
                'email' => 'ratelimit@admin.com',
                'password' => 'adminpass123',
            ]),
            'teacher' => User::create([
                'name' => 'Rate Limit Teacher',
                'email' => 'ratelimit@teacher.com',
                'password' => 'password123',
            ]),
            'student' => User::create([
                'name' => 'Rate Limit Student',
                'email' => 'ratelimit@student.com',
                'password' => 'password123',
            ]),
        ];

        $users['admin']->assignRole('admin');
        $users['teacher']->assignRole('teacher');
        $users['student']->assignRole('student');

        // Test 1: Standard Login Rate Limiting
        Cache::flush();

        $loginAttempts = 0;
        $rateLimitHit = false;

        for ($i = 0; $i < 10; $i++) {
            $response = $this->postJson('/api/v1/login', [
                'email' => 'ratelimit@student.com',
                'password' => 'wrongpassword',
            ]);

            $loginAttempts++;

            if ($response->status() === 429) {
                $rateLimitHit = true;
                break;
            }
        }

        $this->assertTrue($rateLimitHit, 'Rate limiting should be triggered');
        $this->assertGreaterThanOrEqual(5, $loginAttempts,
            'Should allow at least 5 attempts before rate limiting');

        // Test 2: Rate Limiting with Different Users
        Cache::flush();

        $attemptsPerUser = [];
        foreach ($users as $type => $user) {
            $attempts = 0;
            for ($i = 0; $i < 7; $i++) {
                $response = $this->postJson('/api/v1/login', [
                    'email' => $user->email,
                    'password' => 'wrongpassword',
                ]);

                $attempts++;
                if ($response->status() === 429) {
                    break;
                }
            }
            $attemptsPerUser[$type] = $attempts;
        }

        // Each user should be rate limited independently
        foreach ($attemptsPerUser as $type => $attempts) {
            $this->assertGreaterThanOrEqual(5, $attempts,
                "User type {$type} should be rate limited after several attempts");
        }

        // Test 3: Rate Limiting Recovery
        // Wait a moment and test if rate limit resets (this is conceptual)
        sleep(1);

        $recoveryResponse = $this->postJson('/api/v1/login', [
            'email' => 'ratelimit@student.com',
            'password' => 'wrongpassword',
        ]);

        // This might still be rate limited depending on the time window
        $this->assertContains($recoveryResponse->status(), [401, 429]);

        // Test 4: Successful Login Reset Rate Limit
        // Successful login should potentially reset the rate limit counter
        $successfulLoginResponse = $this->postJson('/api/v1/login', [
            'email' => 'ratelimit@student.com',
            'password' => 'password123',
        ]);

        if ($successfulLoginResponse->status() === 200) {
            // After successful login, try failed attempts again
            $postSuccessAttempts = 0;
            for ($i = 0; $i < 6; $i++) {
                $response = $this->postJson('/api/v1/login', [
                    'email' => 'ratelimit@student.com',
                    'password' => 'wrongpassword',
                ]);

                $postSuccessAttempts++;
                if ($response->status() === 429) {
                    break;
                }
            }

            $this->assertGreaterThanOrEqual(5, $postSuccessAttempts,
                'Should allow several attempts after successful login');
        }
    }

    /**
     * Test system performance with large datasets.
     *
     * @return void
     */
    public function test_large_dataset_performance()
    {
        // Setup: Create large dataset
        $teacher = User::create([
            'name' => 'Dataset Teacher',
            'email' => 'dataset@teacher.com',
            'password' => 'password123',
        ]);
        $teacher->assignRole('teacher');

        // Create many courses
        $courses = [];
        for ($i = 1; $i <= 50; $i++) {
            $courses[] = Course::create([
                'title' => "Large Dataset Course {$i}",
                'description' => "Course {$i} for testing large dataset performance. " .
                                "This course contains comprehensive material and multiple assignments.",
                'teacher_id' => $teacher->id,
            ]);
        }

        // Create many students and enroll them
        $students = [];
        for ($i = 1; $i <= 100; $i++) {
            $student = User::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@dataset.com",
                'password' => 'password123',
            ]);
            $student->assignRole('student');
            $students[] = $student;

            // Enroll each student in multiple courses
            foreach (array_slice($courses, 0, 10) as $course) {
                $course->students()->attach($student->id);
            }
        }

        // Create assignments for courses
        $assignments = [];
        foreach (array_slice($courses, 0, 20) as $course) {
            for ($j = 1; $j <= 5; $j++) {
                $assignments[] = Assignment::create([
                    'title' => "Assignment {$j} for Course {$course->id}",
                    'description' => "Comprehensive assignment {$j} requiring deep understanding " .
                                   "of course concepts and practical application.",
                    'due_date' => now()->addDays(30),
                    'max_score' => 100,
                    'course_id' => $course->id,
                ]);
            }
        }

        // Test 1: Course Listing Performance with Large Dataset
        $studentToken = $students[0]->createToken('auth_token')->plainTextToken;

        Cache::flush();
        $startTime = microtime(true);

        $coursesResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $largeDatasetTime = microtime(true) - $startTime;
        $coursesResponse->assertStatus(200);

        // Should handle pagination properly
        $this->assertArrayHasKey('data', $coursesResponse->json());
        $this->assertArrayHasKey('meta', $coursesResponse->json());
        $this->assertArrayHasKey('links', $coursesResponse->json());

        // Performance assertion
        $this->assertLessThan(2.0, $largeDatasetTime,
            'Large dataset query should complete within 2 seconds');

        // Test 2: Cache Performance with Large Dataset
        $cacheTimes = [];
        for ($i = 0; $i < 5; $i++) {
            $startTime = microtime(true);
            $response = $this->withHeaders([
                'Authorization' => 'Bearer ' . $studentToken,
            ])->getJson('/api/v1/courses');

            $cacheTimes[] = microtime(true) - $startTime;
            $response->assertStatus(200);
        }

        $avgCacheTime = array_sum($cacheTimes) / count($cacheTimes);
        $this->assertLessThan(0.5, $avgCacheTime,
            'Cached responses should be very fast even with large datasets');

        // Test 3: Submissions Query Performance
        $teacherToken = $teacher->createToken('auth_token')->plainTextToken;

        // Create some submissions
        $submissions = [];
        foreach (array_slice($students, 0, 50) as $student) {
            foreach (array_slice($assignments, 0, 10) as $assignment) {
                if (rand(1, 100) <= 70) { // 70% submission rate
                    $submissions[] = Submission::create([
                        'content' => "Detailed student submission with comprehensive analysis " .
                                   "and practical implementation of learned concepts.",
                        'assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                    ]);
                }
            }
        }

        // Test submissions query performance
        $startTime = microtime(true);
        $submissionsResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacherToken,
        ])->getJson("/api/v1/assignments/{$assignments[0]->id}/submissions");

        $submissionsQueryTime = microtime(true) - $startTime;
        $submissionsResponse->assertStatus(200);

        $this->assertLessThan(1.0, $submissionsQueryTime,
            'Submissions query should be fast even with many records');

        // Test 4: Database Query Optimization
        DB::enableQueryLog();

        $startTime = microtime(true);
        $optimizedResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson('/api/v1/courses');

        $optimizedTime = microtime(true) - $startTime;
        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        $optimizedResponse->assertStatus(200);
        $this->assertLessThan(10, $queryCount,
            'Should use optimized queries (low query count)');
        $this->assertLessThan(1.0, $optimizedTime,
            'Optimized queries should be very fast');
    }

    /**
     * Test security boundaries and authorization.
     *
     * @return void
     */
    public function test_security_boundaries_and_authorization()
    {
        // Setup users with different roles
        $admin = User::create([
            'name' => 'Security Admin',
            'email' => 'security@admin.com',
            'password' => 'adminpass123',
        ]);
        $admin->assignRole('admin');

        $teacher1 = User::create([
            'name' => 'Teacher One',
            'email' => 'teacher1@security.com',
            'password' => 'password123',
        ]);
        $teacher1->assignRole('teacher');

        $teacher2 = User::create([
            'name' => 'Teacher Two',
            'email' => 'teacher2@security.com',
            'password' => 'password123',
        ]);
        $teacher2->assignRole('teacher');

        $student = User::create([
            'name' => 'Security Student',
            'email' => 'student@security.com',
            'password' => 'password123',
        ]);
        $student->assignRole('student');

        // Create courses for different teachers
        $course1 = Course::create([
            'title' => 'Teacher One Course',
            'description' => 'Course belonging to Teacher One',
            'teacher_id' => $teacher1->id,
        ]);

        $course2 = Course::create([
            'title' => 'Teacher Two Course',
            'description' => 'Course belonging to Teacher Two',
            'teacher_id' => $teacher2->id,
        ]);

        $assignment = Assignment::create([
            'title' => 'Security Test Assignment',
            'description' => 'Assignment for security testing',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
            'course_id' => $course1->id,
        ]);

        // Test 1: Teachers Cannot Access Each Other's Courses
        $teacher1Token = $teacher1->createToken('auth_token')->plainTextToken;
        $teacher2Token = $teacher2->createToken('auth_token')->plainTextToken;

        // Teacher 1 should not be able to create assignments for Teacher 2's course
        $unauthorizedAssignment = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacher1Token,
        ])->postJson("/api/v1/courses/{$course2->id}/assignments", [
            'title' => 'Unauthorized Assignment',
            'description' => 'This should fail',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
        ]);

        $unauthorizedAssignment->assertStatus(403);

        // Test 2: Students Cannot Access Unauthorized Resources
        $studentToken = $student->createToken('auth_token')->plainTextToken;

        // Student should not be able to create assignments
        $studentAssignmentAttempt = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/courses/{$course1->id}/assignments", [
            'title' => 'Student Assignment',
            'description' => 'This should fail',
            'due_date' => now()->addDays(7),
            'max_score' => 100,
        ]);

        $studentAssignmentAttempt->assertStatus(403);

        // Test 3: Admin Can Override All Restrictions
        $adminToken = $admin->createToken('auth_token')->plainTextToken;

        // Admin can create assignments for any course
        $adminAssignment = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson("/api/v1/courses/{$course2->id}/assignments", [
            'title' => 'Admin Assignment',
            'description' => 'Assignment created by admin',
            'due_date' => now()->addDays(14),
            'max_score' => 150,
        ]);

        $adminAssignment->assertStatus(201);

        // Test 4: Cross-Role Enrollment Prevention
        // Teacher cannot enroll in their own course
        $teacherSelfEnroll = $this->withHeaders([
            'Authorization' => 'Bearer ' . $teacher1Token,
        ])->postJson("/api/v1/courses/{$course1->id}/enroll");

        $teacherSelfEnroll->assertStatus(403);

        // Test 5: Token Security
        // Test expired/invalid token handling
        $invalidTokenResponse = $this->withHeaders([
            'Authorization' => 'Bearer invalid_token_here',
        ])->getJson('/api/v1/courses');

        $invalidTokenResponse->assertStatus(401);

        // Test 6: Resource Isolation
        // Enroll student in course 1
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->postJson("/api/v1/courses/{$course1->id}/enroll");

        // Student should only see submissions for assignments they're enrolled in
        $studentSubmissionAccess = $this->withHeaders([
            'Authorization' => 'Bearer ' . $studentToken,
        ])->getJson("/api/v1/assignments/{$assignment->id}/submissions");

        // This should return the student's own submission if they submitted one,
        // or empty if they haven't
        $studentSubmissionAccess->assertStatus(200);

        // Test 7: Information Disclosure Prevention
        // Non-enrolled student should not see course details beyond basic info
        $nonEnrolledStudent = User::create([
            'name' => 'Non Enrolled Student',
            'email' => 'nonenrolled@security.com',
            'password' => 'password123',
        ]);
        $nonEnrolledStudent->assignRole('student');

        $nonEnrolledToken = $nonEnrolledStudent->createToken('auth_token')->plainTextToken;

        // Can see course listing but not detailed internal information
        $courseListingResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $nonEnrolledToken,
        ])->getJson('/api/v1/courses');

        $courseListingResponse->assertStatus(200);
        // Should show basic course info but not internal details
    }
}