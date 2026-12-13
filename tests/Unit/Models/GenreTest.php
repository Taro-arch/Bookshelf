<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Tests\TestCase;

class GenreTest extends TestCase
{
    // fillableの確認
    public function test_fillable()
    {
        $genre = new Genre();

        $this->assertSame([
            'name',
        ], $genre->getFillable());
    }

    // 本との多対多
    public function test_books_relation()
    {
        $relation = (new Genre())->books();

        $this->assertInstanceOf(BelongsToMany::class, $relation);
        $this->assertInstanceOf(Book::class, $relation->getRelated());
        $this->assertSame('book_genre', $relation->getTable());
    }
}
