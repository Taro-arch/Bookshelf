<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class BookTest extends TestCase
{
    // fillableの確認
    public function test_fillable()
    {
        $book = new Book();

        $this->assertSame([
            'user_id',
            'title',
            'author',
            'isbn',
            'published_date',
            'description',
            'image_url',
        ], $book->getFillable());
    }

    // ジャンルとの多対多
    public function test_genres_relation()
    {
        $relation = (new Book())->genres();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf(Genre::class, $relation->getRelated());
        $this->assertSame('book_genre', $relation->getTable());
    }

    // お気に入りユーザーとの多対多
    public function test_users_relation()
    {
        $relation = (new Book())->users();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf(User::class, $relation->getRelated());
        $this->assertSame('favorites', $relation->getTable());
    }

    // レビューとの1対多
    public function test_reviews_relation()
    {
        $relation = (new Book())->reviews();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertInstanceOf(Review::class, $relation->getRelated());
        $this->assertSame('book_id', $relation->getForeignKeyName());
    }
}
