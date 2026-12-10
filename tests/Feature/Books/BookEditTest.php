<?php

namespace Tests\Feature\Books;

use App\Models\User;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookEditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 作成者本人は書籍編集画面を表示できる
     */
    public function test_owner_can_view_book_edit_page(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook($user);

        $response = $this->actingAs($user)
            ->get(route('books.edit', $book));

        $response->assertOk();

        $response->assertSee('テスト書籍');
        $response->assertSee('テスト著者');
        $response->assertSee('1234567890123');
        $response->assertSee('2025-01-01');
        $response->assertSee('テスト説明');
    }

    /**
     * 未認証ユーザーは書籍編集画面を表示できない
     */
    public function test_guest_cannot_view_book_edit_page(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook($user);

        $response = $this->get(route('books.edit', $book));

        $response->assertRedirect('/login');
    }

    /**
     * 他のユーザーは書籍編集画面を表示できない
     */
    public function test_non_owner_cannot_view_book_edit_page(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = $this->createBook($owner);

        $response = $this->actingAs($otherUser)
            ->get(route('books.edit', $book));

        $response->assertForbidden();
    }

    /**
     * 作成者本人は書籍を更新できる
     */
    public function test_owner_can_update_book(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook($user);

        $genre = Genre::create([
            'name' => 'ミステリー',
        ]);

        $response = $this->actingAs($user)
            ->put(route('books.update', $book), [
                'title' => '更新後の書籍',
                'author' => '更新後の著者',
                'isbn' => '9876543210987',
                'published_date' => '2026-01-01',
                'description' => '更新後の説明',
                'image_url' => 'https://example.com/new-book.jpg',
                'genres' => [$genre->id],
            ]);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'user_id' => $user->id,
            'title' => '更新後の書籍',
            'author' => '更新後の著者',
            'isbn' => '9876543210987',
        ]);

        $this->assertTrue(
            $book->fresh()
                ->genres()
                ->whereKey($genre->id)
                ->exists()
        );
    }

    /**
     * バリデーションエラー時は書籍が更新されない
     */
    public function test_book_is_not_updated_when_validation_fails(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook($user);

        $response = $this->actingAs($user)
            ->put(route('books.update', $book), [
                'title' => '',
                'author' => '更新後の著者',
                'isbn' => '9876543210987',
                'published_date' => '2026-01-01',
                'description' => '更新後の説明',
                'image_url' => 'https://example.com/new-book.jpg',
                'genres' => [],
            ]);

        $response->assertSessionHasErrors(['title', 'genres']);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'テスト書籍',
            'isbn' => '1234567890123',
        ]);
    }

    /**
     * 他のユーザーは書籍を更新できない
     */
    public function test_non_owner_cannot_update_book(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = $this->createBook($owner);

        $genre = Genre::create([
            'name' => 'ミステリー',
        ]);

        $response = $this->actingAs($otherUser)
            ->put(route('books.update', $book), [
                'title' => '不正な更新',
                'author' => '不正な著者',
                'isbn' => '9876543210987',
                'published_date' => '2026-01-01',
                'description' => '不正な説明',
                'image_url' => 'https://example.com/new-book.jpg',
                'genres' => [$genre->id],
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'テスト書籍',
            'isbn' => '1234567890123',
        ]);
    }

    /**
     * テスト用の書籍を作成する
     */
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
