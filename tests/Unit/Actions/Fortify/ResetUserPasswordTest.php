<?php

namespace Tests\Unit\Actions\Fortify;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResetUserPasswordTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('validPayloads')]
    public function test_validation_passes_with_valid_payload(array $overrides): void
    {
        $user = User::factory()->create([
            'password' => 'before-password',
        ]);

        $payload = array_merge([
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);

        $action = new ResetUserPassword;
        $action->reset($user, $payload);

        $user->refresh();

        $this->assertTrue(Hash::check($payload['password'], $user->password));
        $this->assertFalse(Hash::check('before-password', $user->password));
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function validPayloads(): array
    {
        return [
            'password 確認用と一致' => [
                [
                    'password' => 'AnotherPass123!',
                    'password_confirmation' => 'AnotherPass123!',
                ],
            ],
            'password 最小文字数の8文字' => [
                [
                    'password' => 'Abcd123!',
                    'password_confirmation' => 'Abcd123!',
                ],
            ],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        $user = User::factory()->create();
        $originalPassword = $user->password;

        $payload = array_merge([
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);

        $action = new ResetUserPassword;

        try {
            $action->reset($user, $payload);

            $this->fail('バリデーションエラーが発生しませんでした。');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($expectedErrorField, $e->errors());
        }

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'password 空文字' => [['password' => ''], 'password'],
            'password null' => [['password' => null], 'password'],
            'password 文字列以外' => [
                ['password' => 123],
                'password',
            ],
            'password 短すぎる' => [
                [
                    'password' => 'abc',
                    'password_confirmation' => 'abc',
                ],
                'password',
            ],
            'password 最小文字数未満の7文字' => [
                [
                    'password' => 'Abcd12!',
                    'password_confirmation' => 'Abcd12!',
                ],
                'password',
            ],
            'password 確認用と不一致' => [
                ['password_confirmation' => 'different-password'],
                'password',
            ],
            'password 確認用が空文字' => [
                ['password_confirmation' => ''],
                'password',
            ],
        ];
    }
}
