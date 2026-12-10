<?php

namespace Tests\Feature\Genres;

use App\Models\User;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenresShowTest extends TestCase
{
    use RefreshDatabase;


    // ジャンル名と紐づく書籍が表示される
    public function test_user_can_view_genre_and_related_books(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        $book = $this->createBook($user, 1);

        $book->genres()->attach($genre->id);

        $response = $this->actingAs($user)
            ->get(route('genres.show', $genre));

        $response->assertOk();

        $response->assertSee('テストジャンル');

        $response->assertSee('テスト書籍1');
    }


    // 書籍が10件ずつページネーションされる
    public function test_genre_books_are_paginated_by_10(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        for ($i = 1; $i <= 11; $i++) {

            $book = $this->createBook($user, $i);

            $book->genres()->attach($genre->id);

        }


        // 1ページ目を確認
        $response = $this->actingAs($user)
            ->get(route('genres.show', $genre));

        $response->assertOk();

        for ($i = 1; $i <= 10; $i++) {
            $response->assertSee('テスト書籍' . $i);
        }

        $response->assertDontSee('テスト書籍11');


        // 2ページ目を確認
        $response = $this->actingAs($user)
            ->get(route('genres.show', [
                'genre' => $genre->id,
                'page' => 2,
            ]));

        $response->assertOk();

        $response->assertSee('テスト書籍11');

        $response->assertDontSee('>テスト書籍1<', false);
    }


    // 未認証ユーザーはジャンル詳細画面を表示できない
    public function test_guest_cannot_view_genre_detail(): void
    {
        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        $response = $this->get(route('genres.show', $genre));

        $response->assertRedirect('/login');
    }


    // テスト用の書籍を作成する
    private function createBook(User $user, int $number): Book
    {
        return Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍' . $number,
            'author' => 'テスト著者',
            'isbn' => str_pad((string) $number, 13, '0', STR_PAD_LEFT),
            'published_date' => '2025-01-01',
            'description' => 'テスト説明',
            'image_url' => 'https://example.com/book.jpg',
        ]);
    }
}
