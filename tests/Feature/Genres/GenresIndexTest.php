<?php

namespace Tests\Feature\Genres;

use App\Models\User;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenresIndexTest extends TestCase
{
    use RefreshDatabase;


    // ジャンル一覧画面を表示できる
    public function test_user_can_view_genres_with_book_counts(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        $book = $this->createBook($user);

        $book->genres()->attach($genre->id);

        $response = $this->actingAs($user)
            ->get(route('genres.index'));

        $response->assertOk();

        $response->assertSee('テストジャンル');

        $response->assertSee('1');
    }


    // 未認証ユーザーはジャンル一覧画面を表示できない
    public function test_guest_cannot_view_genres(): void
    {
        $response = $this->get(route('genres.index'));

        $response->assertRedirect('/login');
    }


    // ジャンル名から詳細画面に遷移できる
    public function test_user_can_view_genre_detail(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        $book = $this->createBook($user);

        $book->genres()->attach($genre->id);

        $response = $this->actingAs($user)
            ->get(route('genres.show', $genre));

        $response->assertOk();

        $response->assertSee('テストジャンル');

        $response->assertSee('テスト書籍');
    }


    // ジャンル登録画面に遷移できる
    public function test_user_can_view_genre_create_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('genres.create'));

        $response->assertOk();
    }


    // ジャンル編集画面に遷移できる
    public function test_user_can_view_genre_edit_page(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        $response = $this->actingAs($user)
            ->get(route('genres.edit', $genre));

        $response->assertOk();

        $response->assertSee('テストジャンル');
    }


    // 書籍が紐付いていないジャンルは削除できる
    public function test_user_can_delete_genre_without_books(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '削除対象ジャンル',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('genres.destroy', $genre));

        $response->assertRedirect(route('genres.index'));

        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('genres', [
            'id' => $genre->id,
        ]);
    }


    // 書籍が紐付いているジャンルは削除できない
    public function test_user_cannot_delete_genre_with_books(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '削除できないジャンル',
        ]);

        $book = $this->createBook($user);

        $book->genres()->attach($genre->id);

        $response = $this->actingAs($user)
            ->delete(route('genres.destroy', $genre));

        $response->assertRedirect(route('genres.index'));

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => '削除できないジャンル',
        ]);
    }


    // テスト用の書籍を作成する
    private function createBook(User $user): Book
    {
        return Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2025-01-01',
            'description' => 'テスト説明',
            'image_url' => 'https://example.com/book.jpg',
        ]);
    }
}
