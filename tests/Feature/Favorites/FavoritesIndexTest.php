<?php

namespace Tests\Feature\Favorites;

use App\Models\User;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class FavoritesIndexTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 認証済みユーザーは自分のお気に入り書籍を表示できる
     */
    public function test_user_can_view_own_favorite_books(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $myBook = $this->createBook($user, 1);
        $otherBook = $this->createBook($otherUser, 2);

        $user->favoriteBooks()->attach($myBook->id);
        $otherUser->favoriteBooks()->attach($otherBook->id);

        $response = $this->actingAs($user)
            ->get(route('favorites.index'));

        $response->assertOk();

        $response->assertSee('テスト書籍1');
        $response->assertDontSee('テスト書籍2');
    }

    /**
     * 未認証ユーザーはお気に入り一覧を表示できない
     */
    public function test_guest_cannot_view_favorite_books(): void
    {
        $response = $this->get(route('favorites.index'));

        $response->assertRedirect('/login');
    }

    /**
     * お気に入り書籍は10件ずつページネーション表示される
     */
    public function test_favorite_books_are_paginated_by_10(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            $book = $this->createBook($user, $i);

            $user->favoriteBooks()->attach($book->id);
        }

        $response = $this->actingAs($user)
            ->get(route('favorites.index'));

        $response->assertOk();

        $viewData = $response->original->getData();

        $paginator = collect($viewData)->first(
            fn ($value) => $value instanceof LengthAwarePaginator
        );

        $this->assertNotNull($paginator);
        $this->assertSame(10, $paginator->perPage());
        $this->assertSame(12, $paginator->total());
        $this->assertSame(2, $paginator->lastPage());
    }

    /**
     * 書籍タイトルから書籍詳細画面にアクセスできる
     */
    public function test_user_can_navigate_to_book_detail_from_favorites(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook($user, 1);

        $user->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($user)
            ->get(route('favorites.index'));

        $response->assertOk();

        $response->assertSee(route('books.show', $book));

        $detailResponse = $this->actingAs($user)
            ->get(route('books.show', $book));

        $detailResponse->assertOk();
    }

    /**
     * テスト用の書籍を作成する
     */
    private function createBook(User $user, int $number): Book
    {
        return Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍' . $number,
            'author' => 'テスト著者',
            'isbn' => sprintf('%013d', $number),
            'published_date' => '2025-01-01',
            'description' => 'テスト説明',
            'image_url' => 'https://example.com/book.jpg',
        ]);
    }
}
