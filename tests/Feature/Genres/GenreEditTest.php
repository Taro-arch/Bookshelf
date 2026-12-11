<?php

namespace Tests\Feature\Genres;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreEditTest extends TestCase
{
    use RefreshDatabase;

    // 編集画面の表示
    public function test_genre_edit_page_is_displayed()
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '小説']);

        $response = $this->actingAs($user)
            ->get(route('genres.edit', $genre));

        $response->assertOk();
        $response->assertSee('小説');
    }

    // 未認証時のリダイレクト
    public function test_guest_is_redirected_to_login_from_genre_edit_page()
    {
        $genre = Genre::create(['name' => '小説']);

        $response = $this->get(route('genres.edit', $genre));

        $response->assertRedirect('/login');
    }

    // ジャンル名の更新
    public function test_genre_name_can_be_updated()
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '小説']);

        $response = $this->actingAs($user)
            ->put(route('genres.update', $genre), [
                'name' => 'ミステリー',
            ]);

        $response->assertRedirect(route('genres.index'));

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => 'ミステリー',
        ]);
    }

    // バリデーションエラー
    public function test_genre_name_update_fails_when_name_is_empty()
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '小説']);

        $response = $this->actingAs($user)
            ->put(route('genres.update', $genre), [
                'name' => '',
            ]);

        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => '小説',
        ]);
    }
}
