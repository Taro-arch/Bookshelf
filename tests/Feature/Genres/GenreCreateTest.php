<?php

namespace Tests\Feature\Genres;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreCreateTest extends TestCase
{
    use RefreshDatabase;

    // 認証済みユーザーはジャンル登録画面を表示できる
    public function test_user_can_view_genre_create_page()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('genres.create'));

        $response->assertOk();
        $response->assertSee('ジャンル名');
    }

    // 未認証ユーザーはジャンル登録画面を表示できない
    public function test_guest_cannot_view_genre_create_page()
    {
        $response = $this->get(route('genres.create'));

        $response->assertRedirect('/login');
    }

    // 認証済みユーザーはジャンルを登録できる
    public function test_user_can_store_genre()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('genres.store'), [
                'name' => 'テストジャンル',
            ]);

        $response->assertRedirect(route('genres.index'));

        $this->assertDatabaseHas('genres', [
            'name' => 'テストジャンル',
        ]);
    }

    // バリデーションエラー時はジャンルが登録されない
    public function test_genre_is_not_stored_when_validation_fails()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('genres.create'))
            ->post(route('genres.store'), [
                'name' => '',
            ]);

        $response->assertRedirect(route('genres.create'));
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseMissing('genres', [
            'name' => '',
        ]);
    }
}
