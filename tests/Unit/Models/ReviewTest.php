<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    // fillableの確認
    public function test_fillable()
    {
        $review = new Review();

        $this->assertSame([
            'user_id',
            'book_id',
            'rating',
            'comment',
        ], $review->getFillable());
    }

    // 本との1対多（逆側）
    public function test_book_relation()
    {
        $relation = (new Review())->book();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertInstanceOf(Book::class, $relation->getRelated());
        $this->assertSame('book_id', $relation->getForeignKeyName());
    }

    // ユーザーとの1対多（逆側）
    public function test_user_relation()
    {
        $relation = (new Review())->user();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertInstanceOf(User::class, $relation->getRelated());
        $this->assertSame('user_id', $relation->getForeignKeyName());
    }

    // いいねしたユーザーとの多対多
    public function test_liked_by_users_relation()
    {
        $relation = (new Review())->likedByUsers();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf(User::class, $relation->getRelated());
        $this->assertSame('review_likes', $relation->getTable());
    }
}
