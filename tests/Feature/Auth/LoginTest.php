<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fortify ログインフローの認証通過判定を検証する Feature テスト。
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'email@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(config('fortify.home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_unregistered_email(): void
    {
        User::factory()->create([
            'email' => 'email@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'fail@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_cannot_login_with_incorrect_password(): void
    {
        $user = User::factory()->create([
            'email' => 'email@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'fail-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_login_with_json_request(): void
    {
        $user = User::factory()->create([
            'email' => 'email@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_returns_json_validation_errors_with_unregistered_email(): void
    {
        User::factory()->create([
            'email' => 'email@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson('/login', [
            'email' => 'fail@example.com',
            'password' => 'password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_returns_json_validation_errors_with_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'email@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson('/login', [
            'email' => 'email@example.com',
            'password' => 'fail-password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['email']);
        $this->assertGuest();
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        $payload = array_merge([
            'email' => 'test@example.com',
            'password' => 'password123',
        ], $overrides);

        $response = $this->postJson('/login', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors($expectedErrorField);
        $this->assertGuest();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'email 空文字' => [['email' => ''], 'email'],
            'email null' => [['email' => null], 'email'],
            'email 文字列以外' => [['email' => 123], 'email'],

            'password 空文字' => [['password' => ''], 'password'],
            'password null' => [['password' => null], 'password'],
            'password 文字列以外' => [
                ['password' => 123],
                'password',
            ],
        ];
    }
}
