<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookIndexTest extends TestCase
{
    use RefreshDatabase;

    // ① 書籍一覧画面の表示
    public function test_books_index_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '小説',
        ]);

        // 11冊の書籍を作成
        for ($i = 1; $i <= 11; $i++) {
            $book = Book::create([
                'user_id' => $user->id,
                'title' => 'テスト書籍'.$i,
                'author' => 'テスト著者',
                'isbn' => '1234567890'.str_pad($i, 3, '0', STR_PAD_LEFT),
                'published_date' => '2025-01-01',
                'description' => 'テスト説明',
                'image_url' => null,
            ]);

            $book->genres()->attach($genre->id);
        }

        // 書籍一覧画面（トップページ）にGETリクエストを送信してレスポンスを戻す
        $response = $this->get('/');

        // HTTPステータスコードが 200 OK であることを確認する
        $response->assertOk();

        // 1ページあたり10件であること
        $response->assertViewHas('books', function ($books) {
            return $books->count() === 10
                && $books->perPage() === 10;
        });

        // ジャンルが表示されること
        $response->assertSee('小説');

        // ページネーションが表示されること
        $response->assertSee('page=2', false);
    }

    // ② 書籍タイトルから詳細画面に遷移できる
    public function test_user_can_access_book_detail_from_index(): void
    {
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '1234567890123',
            'published_date' => '2025-01-01',
            'description' => 'テスト説明',
            'image_url' => null,
        ]);

        $response = $this->get('/');

        $response->assertOk();

        $response->assertSee(
            'href="'.route('books.show', $book).'"',
            false
        );

        $detailResponse = $this->get('/books/'.$book->id);

        $detailResponse->assertOk();
    }

    // ③ ゲストは書籍一覧画面にアクセスできる
    public function test_guest_can_access_books_index(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    // ④ 書籍登録画面へのアクセス
    public function test_guest_is_redirected_and_authenticated_user_can_access_book_create_page(): void
    {
        // 未認証の場合
        $response = $this->get('/books/create');

        $response->assertRedirect('/login');

        // 認証済みの場合
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/books/create');

        $response->assertOk();
    }
}
