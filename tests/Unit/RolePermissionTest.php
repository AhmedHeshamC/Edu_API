<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles for testing
        Role::create(['name' => 'teacher', 'guard_name' => 'web']);
        Role::create(['name' => 'student', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
    }

    /**
     * Test that a role can be assigned to a user.
     *
     * @return void
     */
    public function test_a_role_can_be_assigned_to_a_user()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $user->assignRole('teacher');

        $this->assertTrue($user->hasRole('teacher'));
    }

    /**
     * Test that a user can have multiple roles.
     *
     * @return void
     */
    public function test_a_user_can_have_multiple_roles()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $user->assignRole('teacher');
        $user->assignRole('student');

        $this->assertTrue($user->hasRole('teacher'));
        $this->assertTrue($user->hasRole('student'));
    }

    /**
     * Test that we can check if a user has a specific role.
     *
     * @return void
     */
    public function test_we_can_check_if_user_has_specific_role()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $user->assignRole('admin');

        $this->assertTrue($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('teacher'));
    }
}