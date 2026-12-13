<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     * 正しいメールアドレスとパスワードでログインすることができ、認証トークンが発行される
     */
    public function 正しいメールアドレスとパスワードでログインできる(): void
    {
        // Arrange
        $user = User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        // Act
        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'token_type',
            ])
            ->assertJson([
                'token_type' => 'Bearer',
            ]);
        $this->assertNotEmpty($response->json('access_token'));
    }

    /**
     * @test
     * 登録されていないメールアドレスではログインできない
     */
    public function 登録されていないメールアドレスではログインできない(): void
    {
        // Arrange
        User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        // Act
        $response = $this->postJson('/api/v1/login', [
            'email' => 'wrong@example.com',
            'password' => 'password',
        ]);

        // Assert
        $response->assertUnauthorized();
    }

    /**
     * @test
     * 間違ったパスワードではログインできない
     */
    public function 間違ったパスワードではログインできない(): void
    {
        // Arrange
        User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        // Act
        $response = $this->postJson('/api/v1/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        // Assert
        $response->assertUnauthorized();
    }

    /**
     * @test
     * 必須項目が未入力だとログインできない
     */
    public function 必須項目が未入力だとログインできない(): void
    {
        // Arrange
        $user = User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        // Act
        $response = $this->postJson('/api/v1/login', [
            'email' => '',
            'password' => 'password',
        ]);

        // Assert
        $response->assertUnprocessable();
    }

    /**
     * @test
     * ログアウトするとトークンが無効になる
     */
    public function ログアウトするとトークンが無効になる(): void
    {
        // Arrange
        $user = User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
        ])->postJson('/api/v1/logout');

        // Assert
        $response->assertStatus(200);

        // トークンが削除されているか確認
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);

        // ログアウト後に、同じトークンでは認証できないことの確認
        Auth::forgetGuards();

        $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
        ])->postJson('/api/v1/logout')
            ->assertUnauthorized();

    }
}
