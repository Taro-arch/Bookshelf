<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

use App\Models\User;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;

use App\Http\Requests\ReviewRequest;
use App\Http\Requests\BookRequest;

use Illuminate\Support\Facades\DB;




class BookController extends Controller
{





public function booksIndex()
{
    $books = Book::with('genres')
        ->withAvg('reviews', 'rating')
        ->latest()
        ->paginate(10);

    return view('books.index', compact('books'));
}





public function booksCreate()
{
    $genres = Genre::all();

    return view('books.create', compact('genres'));
}




public function booksShow(Book $book)
{
    return view('books.show', compact('book'));
}






public function booksStore(BookRequest $request)
{
    // バリデーション済みの入力データを取得
    $validated = $request->validated();

    // 書籍を登録
    $book = Book::create([
        'user_id' => $request->user()->id,
        'title' => $validated['title'],
        'author' => $validated['author'],
        'isbn' => $validated['isbn'],
        'published_date' => $validated['published_date'],
        'description' => $validated['description'],
        'image_url' => $validated['image_url'],
    ]);

    // 本とジャンルを紐付ける
    $genreIds = $validated['genres'];

    $book->genres()->attach($genreIds);

    return redirect()->route('books.index');
}





public function booksEdit(Book $book)
{

    $this->authorize('update', $book);

    $genres = Genre::all();

    return view('books.edit',[

    'book' => $book,
    'genres' => $genres,

    ]);

}




public function booksDestroy(Book $book)
{

    $this->authorize('delete', $book);

    $book->delete();

    return redirect()->route('books.index');

}




public function booksUpdate(BookRequest $request, Book $book)
{

    $this->authorize('update', $book);

    $validated = $request->validated();

    $genreIDs = $validated['genres'];

    unset($validated['genres']);


    DB::transaction(function () use ($book, $validated, $genreIDs) {

        //レコードを更新する（ジャンルIDを除く）
        $book->update($validated);

        //中間テーブルにジャンルIDを紐づける
        $book->genres()->sync($genreIDs);

    });


    //書籍詳細画面にリダイレクト
    return redirect()->route('books.show', $book);

}















public function rankingIndex()
{



}







public function favoritesIndex()
{

    $books = Auth::user()
        ->favoriteBooks()
        ->paginate(10);


    return view('favorites.index', compact('books'));


}








public function genresIndex()
{


    $genres = Genre::withCount('books')->get();

    return view('genres.index', compact('genres'));


}

















public function favoritesToggle(Book $book)
{

    $user = Auth::user();

    //その本がお気に入りに登録されてるかどうか
    //お気に入りに登録済みならば、中間テーブル(favoritesTable)から削除する。
    //お気に入りに未登録ならば、中間テーブル(favoritesTable)に追加する。

    if ($user->favoriteBooks->contains($book->id)){

        $user->favoriteBooks()->detach($book->id);

    }else{

        $user->favoriteBooks()->attach($book->id);

    }

    return back();

}








public function reviewsStore(ReviewRequest $request, Book $book)
{

    $user = Auth::user();

    $rating = $request->input('rating');
    $comment = $request->input('comment');

    $user->reviews()->create([

            'book_id' => $book->id,
            'rating' => $rating,
            'comment' => $comment,

    ]);

    return redirect()->route('books.show', $book);

}





public function reviewsLike(Request $request)
{

    $user = Auth::user();

    $reviewId = $request->route('review');

    //いいね済みならば、中間テーブル(reviewLikesTable)から削除する。
    //いいねをまだしてないならば、中間テーブル(reviewLikesTable)に追加する。

    if ($user->likedReviews->contains($reviewId)){

        $user->likedReviews()->detach($reviewId);

    }else{

        $user->likedReviews()->attach($reviewId);

    }

    return back();

}







public function reviewsEdit(Review $review)
{
    $this->authorize('update', $review);

    return view('reviews.edit', compact('review'));
}




public function reviewsDelete(Request $request)
{

    //削除ボタンを押して、自分のレビューを削除する

    $reviewId = $request->route('review');

    $review = Review::findOrFail($reviewId);

    $this->authorize('delete', $review);

    $review->delete();

    return back();

}






public function reviewsUpdate(ReviewRequest $request, Review $review)
{

    $this->authorize('update', $review);

    $validated = $request->validated();

    $review->update($validated);

    return redirect()->route('books.show', $review->book_id);

}





























}
