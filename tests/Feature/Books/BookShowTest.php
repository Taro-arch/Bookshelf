<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookShowTest extends TestCase
{
    use RefreshDatabase;

    // テスト用書籍を作成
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

    // テスト用レビューを作成
    private function createReview(User $user, Book $book): Review
    {
        return Review::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても面白い本でした。',
        ]);
    }

    // ① 書籍詳細画面の表示
    public function test_book_detail_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $book->genres()->attach($genre->id);

        $review = $this->createReview($user, $book);

        DB::table('review_likes')->insert([
            'review_id' => $review->id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get(route('books.show', $book));

        $response->assertOk();

        $response->assertSee('テスト書籍');
        $response->assertSee('テスト著者');
        $response->assertSee('1234567890123');
        $response->assertSee('テスト説明');
        $response->assertSee('https://example.com/book.jpg');
        $response->assertSee('小説');
        $response->assertSee('とても面白い本でした。');
    }

    // ② お気に入りの追加・解除
    public function test_user_can_toggle_book_favorite(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $this->actingAs($user);

        // お気に入り追加
        $response = $this->post(
            route('favorites.toggle', $book)
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        // お気に入り解除
        $this->post(route('favorites.toggle', $book));

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    // ②-2 ゲストはお気に入り操作ができない
    public function test_guest_cannot_toggle_book_favorite(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->post(
            route('favorites.toggle', $book)
        );

        $response->assertRedirect('/login');
    }

    // ③ レビュー投稿
    public function test_user_can_post_review(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->actingAs($user)->post(
            route('reviews.store', $book),
            [
                'rating' => 5,
                'comment' => 'とても面白い本でした。',
            ]
        );

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても面白い本でした。',
        ]);
    }

    // ③-2 不正な評価ではレビューを投稿できない
    public function test_user_cannot_post_review_with_invalid_rating(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->actingAs($user)->from(
            route('books.show', $book)
        )->post(
            route('reviews.store', $book),
            [
                'rating' => 6,
                'comment' => 'テストコメント',
            ]
        );

        $response->assertSessionHasErrors(['rating']);

        $this->assertDatabaseCount('reviews', 0);
    }

    // ③-3 ゲストはレビューを投稿できない
    public function test_guest_cannot_post_review(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->post(
            route('reviews.store', $book),
            [
                'rating' => 5,
                'comment' => 'テストコメント',
            ]
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseCount('reviews', 0);
    }

    // ④ レビューいいねの追加・解除
    public function test_user_can_toggle_review_like(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $review = $this->createReview($user, $book);

        $this->actingAs($user);

        // いいね追加
        $this->post(route('reviews.like', $review));

        $this->assertDatabaseHas('review_likes', [
            'review_id' => $review->id,
            'user_id' => $user->id,
        ]);

        // いいね解除
        $this->post(route('reviews.like', $review));

        $this->assertDatabaseMissing('review_likes', [
            'review_id' => $review->id,
            'user_id' => $user->id,
        ]);
    }

    // ④-2 ゲストはレビューにいいねできない
    public function test_guest_cannot_like_review(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $review = $this->createReview($user, $book);

        $response = $this->post(
            route('reviews.like', $review)
        );

        $response->assertRedirect('/login');
    }

    // ⑤ レビュー編集画面へのアクセス
    public function test_review_owner_can_access_edit_page(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $review = $this->createReview($user, $book);

        $response = $this->actingAs($user)->get(
            route('reviews.edit', $review)
        );

        $response->assertOk();
    }

    // ⑤-2 他人のレビューは編集できない
    public function test_user_cannot_access_other_users_review_edit_page(): void
    {
        $owner = User::factory()->create();

        $otherUser = User::factory()->create();

        $book = $this->createBook($owner);

        $review = $this->createReview($owner, $book);

        $response = $this->actingAs($otherUser)->get(
            route('reviews.edit', $review)
        );

        $response->assertForbidden();
    }

    // ⑤-3 ゲストはレビュー編集画面にアクセスできない
    public function test_guest_cannot_access_review_edit_page(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $review = $this->createReview($user, $book);

        $response = $this->get(
            route('reviews.edit', $review)
        );

        $response->assertRedirect('/login');
    }

    // ⑥ レビュー削除と関連いいねの削除
    public function test_review_owner_can_delete_review_and_related_likes(): void
    {
        $user = User::factory()->create();

        $otherUser = User::factory()->create();

        $book = $this->createBook($user);

        $review = $this->createReview($user, $book);

        DB::table('review_likes')->insert([
            [
                'review_id' => $review->id,
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'review_id' => $review->id,
                'user_id' => $otherUser->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($user)->delete(
            route('reviews.destroy', $review)
        );

        $this->assertDatabaseMissing('reviews', [
            'id' => $review->id,
        ]);

        $this->assertDatabaseMissing('review_likes', [
            'review_id' => $review->id,
        ]);
    }

    // ⑥-2 他人のレビューは削除できない
    public function test_user_cannot_delete_other_users_review(): void
    {
        $owner = User::factory()->create();

        $otherUser = User::factory()->create();

        $book = $this->createBook($owner);

        $review = $this->createReview($owner, $book);

        $response = $this->actingAs($otherUser)->delete(
            route('reviews.destroy', $review)
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
        ]);
    }

    // ⑦ 書籍編集画面へのアクセス
    public function test_book_owner_can_access_edit_page(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->actingAs($user)->get(
            route('books.edit', $book)
        );

        $response->assertOk();
    }

    // ⑦-2 他人の書籍は編集できない
    public function test_user_cannot_access_other_users_book_edit_page(): void
    {
        $owner = User::factory()->create();

        $otherUser = User::factory()->create();

        $book = $this->createBook($owner);

        $response = $this->actingAs($otherUser)->get(
            route('books.edit', $book)
        );

        $response->assertForbidden();
    }

    // ⑦-3 ゲストは書籍編集画面にアクセスできない
    public function test_guest_cannot_access_book_edit_page(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->get(
            route('books.edit', $book)
        );

        $response->assertRedirect('/login');
    }

    // ⑧ 書籍削除と関連データの削除
    public function test_book_owner_can_delete_book_and_related_data(): void
    {
        $user = User::factory()->create();

        $otherUser = User::factory()->create();

        $book = $this->createBook($user);

        $genre = Genre::create([
            'name' => '小説',
        ]);

        $book->genres()->attach($genre->id);

        $review = $this->createReview($user, $book);

        DB::table('favorites')->insert([
            'user_id' => $otherUser->id,
            'book_id' => $book->id,
        ]);

        DB::table('review_likes')->insert([
            'review_id' => $review->id,
            'user_id' => $otherUser->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->delete(
            route('books.destroy', $book)
        );

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);

        $this->assertDatabaseMissing('reviews', [
            'book_id' => $book->id,
        ]);

        $this->assertDatabaseMissing('favorites', [
            'book_id' => $book->id,
        ]);

        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
        ]);

        $this->assertDatabaseMissing('review_likes', [
            'review_id' => $review->id,
        ]);
    }

    // ⑧-2 他人の書籍は削除できない
    public function test_user_cannot_delete_other_users_book(): void
    {
        $owner = User::factory()->create();

        $otherUser = User::factory()->create();

        $book = $this->createBook($owner);

        $response = $this->actingAs($otherUser)->delete(
            route('books.destroy', $book)
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
        ]);
    }

    // ⑧-3 ゲストは書籍を削除できない
    public function test_guest_cannot_delete_book(): void
    {
        $user = User::factory()->create();

        $book = $this->createBook($user);

        $response = $this->delete(
            route('books.destroy', $book)
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
        ]);
    }
}
