<?php

namespace Tests\Unit\Actions\Fortify;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateNewUserTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('validPayloads')]
    public function test_validation_passes_with_valid_payload(array $overrides): void
    {
        $payload = array_merge([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);

        $action = new CreateNewUser;
        $user = $action->create($payload);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $payload['name'],
            'email' => $payload['email'],
        ]);
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function validPayloads(): array
    {
        return [
        '基本の入力' => [[]],
        'name 1文字' => [['name' => 'あ']],
        'name 254文字' => [['name' => str_repeat('あ', 254)]],
        'name 255文字' => [['name' => str_repeat('あ', 255)]],
        'name 絵文字あり' => [['name' => 'テスト😊']],
        'email 別の有効なアドレス' => [
            ['email' => 'another@example.com'],
        ],
        'password 確認用と一致' => [
            [
                'password' => 'AnotherPass123!',
                'password_confirmation' => 'AnotherPass123!',
            ],
        ],
    ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_validation_fails(array $overrides, string $expectedErrorField): void
    {
        $payload = array_merge([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);

        $action = new CreateNewUser;

        try {
            $action->create($payload);
            $this->fail('バリデーションエラーが発生しませんでした。');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($expectedErrorField, $e->errors());
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'name 空文字' => [['name' => ''], 'name'],
            'name null' => [['name' => null], 'name'],
            'name 256文字' => [
                ['name' => str_repeat('あ', 256)],
                'name',
            ],
            'name 文字列以外' => [['name' => 123], 'name'],

            'email 空文字' => [['email' => ''], 'email'],
            'email null' => [['email' => null], 'email'],
            'email 不正な形式' => [
                ['email' => 'invalid-email'],
                'email',
            ],
            'email 文字列以外' => [['email' => 123], 'email'],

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

    public function test_validation_fails_when_email_already_exists(): void
    {
        $user = User::factory()->create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
        ]);

        $payload = [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $action = new CreateNewUser;
        
        try {
            $action->create($payload);
            $this->fail('バリデーションエラーが発生しませんでした。');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }
    }
}
