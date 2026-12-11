<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCreateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 認証済みユーザーは書籍登録画面を表示できる
     */
    public function test_authenticated_user_can_view_book_create_page(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '文学',
        ]);

        $response = $this->actingAs($user)
            ->get(route('books.create'));

        $response->assertOk();

        $response->assertSee('name="title"', false);
        $response->assertSee('name="author"', false);
        $response->assertSee('name="isbn"', false);
        $response->assertSee('name="published_date"', false);
        $response->assertSee('name="description"', false);
        $response->assertSee('name="image_url"', false);
        $response->assertSee('name="genres[]"', false);

        $response->assertSee('文学');
    }

    /**
     * 未認証ユーザーは書籍登録画面を表示できない
     */
    public function test_guest_cannot_view_book_create_page(): void
    {
        $response = $this->get(route('books.create'));

        $response->assertRedirect('/login');
    }

    /**
     * 認証済みユーザーは書籍を登録できる
     */
    public function test_authenticated_user_can_store_book(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '文学',
        ]);

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => 'テスト書籍',
                'author' => 'テスト著者',
                'isbn' => '1234567890123',
                'published_date' => '2025-01-01',
                'description' => 'テスト説明',
                'image_url' => 'https://example.com/book.jpg',
                'genres' => [$genre->id],
            ]);

        $this->assertDatabaseHas('books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
        ]);

        $book = Book::where('isbn', '1234567890123')->first();

        $this->assertTrue(
            $book->genres()->whereKey($genre->id)->exists()
        );
    }

    /**
     * バリデーションエラーが発生すると書籍は登録されない
     */
    public function test_book_is_not_stored_when_validation_fails(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '文学',
        ]);

        $response = $this->actingAs($user)
            ->post(route('books.store'), [
                'title' => '',
                'author' => 'テスト著者',
                'isbn' => '1234567890123',
                'published_date' => '2025-01-01',
                'description' => 'テスト説明',
                'image_url' => 'https://example.com/book.jpg',
                'genres' => [$genre->id],
            ]);

        $response->assertSessionHasErrors('title');

        $this->assertDatabaseMissing('books', [
            'isbn' => '1234567890123',
        ]);
    }

    /**
     * 未認証ユーザーは書籍を登録できない
     */
    public function test_guest_cannot_store_book(): void
    {
        $response = $this->post(route('books.store'), [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2025-01-01',
            'description' => 'テスト説明',
            'image_url' => 'https://example.com/book.jpg',
            'genres' => [1],
        ]);

        $response->assertRedirect('/login');

        $this->assertDatabaseMissing('books', [
            'isbn' => '1234567890123',
        ]);
    }
}
