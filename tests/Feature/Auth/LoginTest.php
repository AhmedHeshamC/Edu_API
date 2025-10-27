<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a user can login with correct credentials.
     *
     * @return void
     */
    public function test_user_can_login_with_correct_credentials()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $loginData = [
            'email' => 'john@example.com',
            'password' => 'password',
        ];

        $response = $this->postJson('/api/v1/login', $loginData);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'user' => [
                         'id',
                         'name',
                         'email',
                         'created_at',
                         'updated_at',
                     ],
                     'token',
                 ]);
    }

    /**
     * Test that login fails with incorrect credentials.
     *
     * @return void
     */
    public function test_login_fails_with_incorrect_credentials()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $loginData = [
            'email' => 'john@example.com',
            'password' => 'wrong-password',
        ];

        $response = $this->postJson('/api/v1/login', $loginData);

        $response->assertStatus(401)
                 ->assertJson([
                     'message' => 'Invalid credentials',
                 ]);
    }

    /**
     * Test that login fails with non-existent user.
     *
     * @return void
     */
    public function test_login_fails_with_non_existent_user()
    {
        $loginData = [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ];

        $response = $this->postJson('/api/v1/login', $loginData);

        $response->assertStatus(401)
                 ->assertJson([
                     'message' => 'Invalid credentials',
                 ]);
    }

    /**
     * Test that login fails with invalid data.
     *
     * @return void
     */
    public function test_login_fails_with_invalid_data()
    {
        $invalidData = [
            'email' => 'invalid-email',
            'password' => '',
        ];

        $response = $this->postJson('/api/v1/login', $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email', 'password']);
    }

    /**
     * Test that login endpoint is rate limited.
     *
     * @return void
     */
    public function test_login_endpoint_is_rate_limited()
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
        ]);

        $loginData = [
            'email' => 'john@example.com',
            'password' => 'wrong-password', // Use wrong password to avoid successful login
        ];

        // Hit the login endpoint more times than the rate limit allows
        // Login rate limiter is set to 5 requests per minute, so we'll hit it 6 times
        for ($i = 0; $i < 6; $i++) {
            $response = $this->postJson('/api/v1/login', $loginData);
        }

        // The last request should be rate limited
        $response->assertStatus(429)
                 ->assertJson([
                     'message' => 'Too Many Attempts.',
                 ]);
    }
}