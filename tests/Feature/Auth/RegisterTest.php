<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register(): void
    {
        $payload = [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->post('/register', $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(config('fortify.home'));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'name' => $payload['name'],
            'email' => $payload['email'],
        ]);

        $user = User::where('email', $payload['email'])->firstOrFail();

        $this->assertTrue(Hash::check($payload['password'], $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_default_categories_are_created_after_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(config('fortify.home'));

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertDatabaseCount('categories', 3);

        foreach (['仕事', '生活', '勉強'] as $name) {
            $this->assertDatabaseHas('categories', [
                'user_id' => $user->id,
                'name' => $name,
            ]);
        }
    }

    public function test_guest_can_register_with_json_request(): void
    {
        $payload = [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/register', $payload);

        $response->assertCreated();

        $user = User::where('email', $payload['email'])->firstOrFail();

        $this->assertDatabaseHas('users', [
            'name' => $payload['name'],
            'email' => $payload['email'],
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_returns_json_validation_errors_for_invalid_input(): void
    {
        $payload = [
            'name' => '',
            'email' => '',
            'password' => '',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/register', $payload);

        $response->assertUnprocessable();

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();

        $response->assertJsonValidationErrors([
            'name',
            'email',
            'password',
        ]);
    }
}
