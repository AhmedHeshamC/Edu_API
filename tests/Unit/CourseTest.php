<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a course belongs to a teacher.
     *
     * @return void
     */
    public function test_course_belongs_to_a_teacher()
    {
        $teacher = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $course = Course::create([
            'title' => 'Laravel Development',
            'description' => 'Learn Laravel from scratch',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertInstanceOf(User::class, $course->teacher);
        $this->assertEquals($teacher->id, $course->teacher->id);
        $this->assertEquals('John Doe', $course->teacher->name);
    }

    /**
     * Test that a course can be created with proper data.
     *
     * @return void
     */
    public function test_course_can_be_created()
    {
        $teacher = User::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password',
        ]);

        $course = Course::create([
            'title' => 'PHP Fundamentals',
            'description' => 'Learn the basics of PHP programming',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertInstanceOf(Course::class, $course);
        $this->assertEquals('PHP Fundamentals', $course->title);
        $this->assertEquals('Learn the basics of PHP programming', $course->description);
        $this->assertEquals($teacher->id, $course->teacher_id);
    }

    /**
     * Test that a course can be saved to database.
     *
     * @return void
     */
    public function test_course_can_be_saved_to_database()
    {
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertDatabaseHas('courses', [
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertNotNull($course->id);
    }

    /**
     * Test that a teacher can have multiple courses.
     *
     * @return void
     */
    public function test_teacher_can_have_multiple_courses()
    {
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);

        $course1 = Course::create([
            'title' => 'Course 1',
            'description' => 'Description 1',
            'teacher_id' => $teacher->id,
        ]);

        $course2 = Course::create([
            'title' => 'Course 2',
            'description' => 'Description 2',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertCount(2, $teacher->courses);
        $this->assertTrue($teacher->courses->contains($course1));
        $this->assertTrue($teacher->courses->contains($course2));
    }

    /**
     * Test that a course can have many students.
     *
     * @return void
     */
    public function test_course_can_have_many_students()
    {
        $teacher = User::create([
            'name' => 'Test Teacher',
            'email' => 'teacher@example.com',
            'password' => 'password',
        ]);

        $student1 = User::create([
            'name' => 'Student 1',
            'email' => 'student1@example.com',
            'password' => 'password',
        ]);

        $student2 = User::create([
            'name' => 'Student 2',
            'email' => 'student2@example.com',
            'password' => 'password',
        ]);

        $course = Course::create([
            'title' => 'Test Course',
            'description' => 'Test Description',
            'teacher_id' => $teacher->id,
        ]);

        // Attach students to the course
        $course->students()->attach($student1->id);
        $course->students()->attach($student2->id);

        $this->assertCount(2, $course->students);
        $this->assertTrue($course->students->contains($student1));
        $this->assertTrue($course->students->contains($student2));
    }

    /**
     * Test that a student can be enrolled in multiple courses.
     *
     * @return void
     */
    public function test_student_can_be_enrolled_in_multiple_courses()
    {
        $teacher1 = User::create([
            'name' => 'Teacher 1',
            'email' => 'teacher1@example.com',
            'password' => 'password',
        ]);

        $teacher2 = User::create([
            'name' => 'Teacher 2',
            'email' => 'teacher2@example.com',
            'password' => 'password',
        ]);

        $student = User::create([
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => 'password',
        ]);

        $course1 = Course::create([
            'title' => 'Course 1',
            'description' => 'Description 1',
            'teacher_id' => $teacher1->id,
        ]);

        $course2 = Course::create([
            'title' => 'Course 2',
            'description' => 'Description 2',
            'teacher_id' => $teacher2->id,
        ]);

        // Enroll student in courses
        $student->enrolledCourses()->attach($course1->id);
        $student->enrolledCourses()->attach($course2->id);

        $this->assertCount(2, $student->enrolledCourses);
        $this->assertTrue($student->enrolledCourses->contains($course1));
        $this->assertTrue($student->enrolledCourses->contains($course2));
    }
}