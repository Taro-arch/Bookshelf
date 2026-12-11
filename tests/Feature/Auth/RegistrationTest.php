<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // ① 会員登録画面の表示
    public function test_register_page_is_displayed(): void
    {
        $response = $this->get('/register');

        $response->assertOk();

        $response->assertSee('name="name"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
    }

    // ② 正常な情報を送信するとユーザーが作成される
    public function test_user_can_register_with_valid_data(): void
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
        ]);

        $user = User::where('email', 'test@example.com')->first();

        $this->assertTrue(
            Hash::check('password123', $user->password)
        );
    }

    // ③ バリデーションに失敗するとエラーになる
    public function test_user_cannot_register_with_invalid_data(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'name',
            'email',
            'password',
        ]);

        $this->assertDatabaseCount('users', 0);
    }

    // ④ ログイン画面へのリンクが表示される
    public function test_register_page_has_login_link(): void
    {
        $response = $this->get('/register');

        $response->assertSee('href="http://localhost/login"', false);
    }

    // ⑤ ログイン画面が表示される
    public function test_login_page_is_displayed(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }
}
