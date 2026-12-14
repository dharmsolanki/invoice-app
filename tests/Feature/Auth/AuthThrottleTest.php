<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_is_limited_to_10_requests_per_hour(): void
    {
        // Galat data bhejte hain, taaki koi account na bane, par request gini jaye.
        for ($i = 1; $i <= 10; $i++) {
            $this->post('/register', [])->assertStatus(302);
        }

        $this->post('/register', [])->assertStatus(429);
    }

    public function test_forgot_password_is_limited_to_5_requests_per_minute(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertStatus(302);
        }

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertStatus(429);
    }

    public function test_login_locks_after_5_wrong_passwords_even_for_the_right_one(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}