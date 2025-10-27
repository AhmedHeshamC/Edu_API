<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles for testing with both guards
        $roles = ['teacher', 'student', 'admin'];
        foreach ($roles as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
            Role::create(['name' => $role, 'guard_name' => 'sanctum']);
        }
    }

    /**
     * Test that a teacher can create a course.
     *
     * @return void
     */
    public function test_teacher_can_create_a_course()
    {
        $teacher = User::create([
            'name' => 'John Doe',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $courseData = [
            'title' => 'Laravel Development',
            'description' => 'Learn Laravel from scratch',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', $courseData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'title',
                     'description',
                     'teacher_id',
                     'created_at',
                     'updated_at',
                 ]);

        $this->assertDatabaseHas('courses', [
            'title' => 'Laravel Development',
            'description' => 'Learn Laravel from scratch',
            'teacher_id' => $teacher->id,
        ]);
    }

    /**
     * Test that a student cannot create a course.
     *
     * @return void
     */
    public function test_student_cannot_create_a_course()
    {
        $student = User::create([
            'name' => 'Jane Doe',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        $courseData = [
            'title' => 'Python Programming',
            'description' => 'Learn Python programming',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', $courseData);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('courses', [
            'title' => 'Python Programming',
        ]);
    }

    /**
     * Test that an admin can create a course.
     *
     * @return void
     */
    public function test_admin_can_create_a_course()
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $admin->assignRole('admin');

        $token = $admin->createToken('auth_token')->plainTextToken;

        $courseData = [
            'title' => 'JavaScript Basics',
            'description' => 'Learn JavaScript fundamentals',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', $courseData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('courses', [
            'title' => 'JavaScript Basics',
            'teacher_id' => $admin->id,
        ]);
    }

    /**
     * Test that an unauthenticated user cannot create a course.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_create_a_course()
    {
        $courseData = [
            'title' => 'React Development',
            'description' => 'Learn React.js',
        ];

        $response = $this->postJson('/api/v1/courses', $courseData);

        $response->assertStatus(401);

        $this->assertDatabaseMissing('courses', [
            'title' => 'React Development',
        ]);
    }

    /**
     * Test that course creation fails with invalid data.
     *
     * @return void
     */
    public function test_course_creation_fails_with_invalid_data()
    {
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        $token = $teacher->createToken('auth_token')->plainTextToken;

        $invalidData = [
            'title' => '',
            'description' => '',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/courses', $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title', 'description']);
    }

    /**
     * Test that an authenticated user can view courses.
     *
     * @return void
     */
    public function test_authenticated_user_can_view_courses()
    {
        // Create some courses
        $teacher1 = User::create([
            'name' => 'Teacher 1',
            'email' => 'teacher1@example.com',
            'password' => 'password',
        ]);
        $teacher1->assignRole('teacher');

        $teacher2 = User::create([
            'name' => 'Teacher 2',
            'email' => 'teacher2@example.com',
            'password' => 'password',
        ]);
        $teacher2->assignRole('teacher');

        $course1 = Course::create([
            'title' => 'Laravel Development',
            'description' => 'Learn Laravel from scratch',
            'teacher_id' => $teacher1->id,
        ]);

        $course2 = Course::create([
            'title' => 'PHP Fundamentals',
            'description' => 'Learn the basics of PHP',
            'teacher_id' => $teacher2->id,
        ]);

        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id',
                            'title',
                            'description',
                            'teacher' => [
                                'id',
                                'name',
                                'email',
                            ],
                            'created_at',
                            'updated_at',
                        ],
                    ],
                    'links' => [
                        'first',
                        'last',
                        'prev',
                        'next',
                    ],
                    'meta' => [
                        'current_page',
                        'from',
                        'last_page',
                        'per_page',
                        'to',
                        'total',
                    ],
                ]);

        $this->assertEquals(2, count($response->json('data')));
    }

    /**
     * Test that an unauthenticated user cannot view courses.
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_view_courses()
    {
        $response = $this->getJson('/api/v1/courses');

        $response->assertStatus(401);
    }

    /**
     * Test that courses list is empty when no courses exist.
     *
     * @return void
     */
    public function test_courses_list_is_empty_when_no_courses_exist()
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                    'data' => [],
                    'links',
                    'meta',
                ]);

        $this->assertEquals(0, count($response->json('data')));
    }

    /**
     * Test that course list is cached.
     *
     * @return void
     */
    public function test_course_list_is_cached()
    {
        // Create some courses
        $teacher = User::create([
            'name' => 'Teacher 1',
            'email' => 'teacher1@example.com',
            'password' => 'password',
        ]);
        $teacher->assignRole('teacher');

        Course::create([
            'title' => 'Laravel Development',
            'description' => 'Learn Laravel from scratch',
            'teacher_id' => $teacher->id,
        ]);

        Course::create([
            'title' => 'PHP Fundamentals',
            'description' => 'Learn the basics of PHP',
            'teacher_id' => $teacher->id,
        ]);

        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);
        $student->assignRole('student');

        $token = $student->createToken('auth_token')->plainTextToken;

        // Mock the Cache facade to track remember calls
        Cache::spy();

        // Make first request to the courses endpoint
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/courses');

        // Assert that Cache::remember was called (indicating caching is working)
        Cache::shouldHaveReceived('remember')->once();
    }
}