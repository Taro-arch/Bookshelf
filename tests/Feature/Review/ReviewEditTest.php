<?php

namespace Tests\Feature\Reviews;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewEditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 投稿者本人はレビュー編集画面を表示できる
     */
    public function test_owner_can_view_review_edit_page(): void
    {
        $user = User::factory()->create();
        $review = $this->createReview($user);

        $response = $this->actingAs($user)
            ->get(route('reviews.edit', $review));

        $response->assertOk();

        $response->assertSee('value="4"', false);
        $response->assertSee('既存コメント');
    }

    /**
     * 未認証ユーザーはレビュー編集画面を表示できない
     */
    public function test_guest_cannot_view_review_edit_page(): void
    {
        $user = User::factory()->create();
        $review = $this->createReview($user);

        $response = $this->get(route('reviews.edit', $review));

        $response->assertRedirect('/login');
    }

    /**
     * 他のユーザーはレビュー編集画面を表示できない
     */
    public function test_non_owner_cannot_view_review_edit_page(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $review = $this->createReview($owner);

        $response = $this->actingAs($otherUser)
            ->get(route('reviews.edit', $review));

        $response->assertForbidden();
    }

    /**
     * 投稿者本人はレビューを更新できる
     */
    public function test_owner_can_update_review(): void
    {
        $user = User::factory()->create();
        $review = $this->createReview($user);

        $response = $this->actingAs($user)
            ->put(route('reviews.update', $review), [
                'rating' => 5,
                'comment' => '更新後のコメント',
            ]);

        $response->assertRedirect(
            route('books.show', $review->book_id)
        );

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'user_id' => $user->id,
            'rating' => 5,
            'comment' => '更新後のコメント',
        ]);
    }

    /**
     * バリデーションエラー時はレビューが更新されない
     */
    public function test_review_is_not_updated_when_validation_fails(): void
    {
        $user = User::factory()->create();
        $review = $this->createReview($user);

        $response = $this->actingAs($user)
            ->put(route('reviews.update', $review), [
                'rating' => 6,
                'comment' => '更新後のコメント',
            ]);

        $response->assertSessionHasErrors('rating');

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 4,
            'comment' => '既存コメント',
        ]);
    }

    /**
     * 他のユーザーはレビューを更新できない
     */
    public function test_non_owner_cannot_update_review(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $review = $this->createReview($owner);

        $response = $this->actingAs($otherUser)
            ->put(route('reviews.update', $review), [
                'rating' => 5,
                'comment' => '不正な更新',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'user_id' => $owner->id,
            'rating' => 4,
            'comment' => '既存コメント',
        ]);
    }

    /**
     * テスト用のレビューを作成する
     */
    private function createReview(User $user): Review
    {
        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2025-01-01',
            'description' => 'テスト説明',
            'image_url' => 'https://example.com/book.jpg',
        ]);

        return Review::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => '既存コメント',
        ]);
    }
}
