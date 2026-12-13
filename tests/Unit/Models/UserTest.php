<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class UserTest extends TestCase
{
    // fillableの確認
    public function test_fillable()
    {
        $user = new User();

        $this->assertSame([
            'name',
            'email',
            'email_verified_at',
            'password',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'two_factor_confirmed_at',
            'remember_token',
        ], $user->getFillable());
    }

    // hiddenの確認
    public function test_hidden()
    {
        $user = new User();

        $this->assertSame([
            'password',
            'remember_token',
        ], $user->getHidden());
    }

    // castsの確認
    public function test_casts()
    {
        $user = new User();

        $casts = $user->getCasts();

        $this->assertSame('datetime', $casts['email_verified_at']);
        $this->assertSame('hashed', $casts['password']);
    }

    // お気に入りの本との多対多
    public function test_favorite_books_relation()
    {
        $relation = (new User())->favoriteBooks();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf(Book::class, $relation->getRelated());
        $this->assertSame('favorites', $relation->getTable());
    }

    // レビューとの1対多
    public function test_reviews_relation()
    {
        $relation = (new User())->reviews();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertInstanceOf(Review::class, $relation->getRelated());
        $this->assertSame('user_id', $relation->getForeignKeyName());
    }

    // いいねしたレビューとの多対多
    public function test_liked_reviews_relation()
    {
        $relation = (new User())->likedReviews();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf(Review::class, $relation->getRelated());
        $this->assertSame('review_likes', $relation->getTable());
    }
}
