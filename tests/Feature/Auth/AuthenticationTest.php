<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // ① ログイン画面の表示
    public function test_login_page_is_displayed(): void
    {
        $response = $this->get('/login');

        $response->assertOk();

        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    // ② 正常な情報を送信するとログインできる
    public function test_user_can_login_with_valid_data(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    // ③ 不正な情報を送信するとエラーになる
    public function test_user_cannot_login_with_invalid_data(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect('/login');

        $response->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    // ④ 会員登録画面へのリンクが表示される
    public function test_login_page_has_register_link(): void
    {
        $response = $this->get('/login');

        $response->assertSee(
            'href="' . route('register') . '"',
            false
        );
    }

    // ⑤ ログイン済みユーザーがログイン画面・会員登録画面にアクセスするとトップページへリダイレクトされる
    public function test_authenticated_user_is_redirected_from_login_and_register_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/login')->assertRedirect('/');

        $this->get('/register')->assertRedirect('/');
    }
}