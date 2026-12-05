<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Book;

class BookTest extends TestCase
{
    use RefreshDatabase;


    public function test_guest_can_view_book_list(): void
    {
        //ゲストが書籍一覧画面を表示できる
        $response = $this->get('/');

        $response->assertStatus(200);
    }


    public function test_guest_can_see_books_in_book_list(): void
{
    $book = Book::factory()->create();

    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee($book->title);
}


public function test_guest_can_view_book_detail(): void
{
    $book = Book::factory()->create();

    $response = $this->get(route('books.show', $book));

    $response->assertStatus(200);
    $response->assertSee($book->title);
    $response->assertSee($book->author);
}


}
