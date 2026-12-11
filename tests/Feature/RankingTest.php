<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    // ランキング画面の表示・降順・TOP10・レビューなしの除外
    public function test_ranking_page_displays_top_10_books_in_descending_order()
    {
        $users = User::factory()->count(5)->create();

        $ratings = [
            [5, 5, 5, 5, 5],
            [5, 5, 5, 5, 4],
            [5, 5, 5, 4, 4],
            [5, 5, 4, 4, 4],
            [5, 4, 4, 4, 4],
            [4, 4, 4, 4, 4],
            [4, 4, 4, 4, 3],
            [4, 4, 4, 3, 3],
            [4, 4, 3, 3, 3],
            [4, 3, 3, 3, 3],
            [3, 3, 3, 3, 3],
            [3, 3, 3, 3, 2],
        ];

        foreach ($ratings as $i => $bookRatings) {
            $book = Book::create([
                'user_id' => $users[0]->id,
                'title' => 'ランキング対象'.sprintf('%02d', $i + 1),
                'author' => 'テスト著者',
                'isbn' => sprintf('978000000%04d', $i + 1),
                'published_date' => '2025-01-01',
                'description' => 'テスト用書籍',
                'image_url' => null,
            ]);

            foreach ($bookRatings as $j => $rating) {
                Review::create([
                    'user_id' => $users[$j]->id,
                    'book_id' => $book->id,
                    'rating' => $rating,
                    'comment' => 'テストレビュー',
                ]);
            }
        }

        // レビューがない書籍
        Book::create([
            'user_id' => $users[0]->id,
            'title' => 'レビューなし書籍',
            'author' => 'テスト著者',
            'isbn' => '9780000009999',
            'published_date' => '2025-01-01',
            'description' => 'テスト用書籍',
            'image_url' => null,
        ]);

        $response = $this->get(route('ranking.index'));

        $response->assertOk();

        $response->assertSeeInOrder([
            'ランキング対象01',
            'ランキング対象02',
            'ランキング対象03',
            'ランキング対象04',
            'ランキング対象05',
            'ランキング対象06',
            'ランキング対象07',
            'ランキング対象08',
            'ランキング対象09',
            'ランキング対象10',
        ]);

        $response->assertDontSee('ランキング対象11');
        $response->assertDontSee('ランキング対象12');
        $response->assertDontSee('レビューなし書籍');
    }

    // ゲストもランキング画面にアクセスできる
    public function test_guest_can_access_ranking_page()
    {
        $response = $this->get(route('ranking.index'));

        $response->assertOk();
    }
}
