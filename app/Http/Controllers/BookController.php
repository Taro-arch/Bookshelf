<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Http\Requests\GenreRequest;
use App\Http\Requests\ReviewRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        return view('books.edit', [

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

            // レコードを更新する（ジャンルIDを除く）
            $book->update($validated);

            // 中間テーブルにジャンルIDを紐づける
            $book->genres()->sync($genreIDs);

        });

        // 書籍詳細画面にリダイレクト
        return redirect()->route('books.show', $book);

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

    public function genresShow(Genre $genre)
    {

        $books = $genre->books()->paginate(10);

        return view('genres.show', compact('genre', 'books'));

    }

    public function genresCreate()
    {
        return view('genres.create');
    }

    public function genresStore(GenreRequest $request)
    {

        $validated = $request->validated();

        Genre::create($validated);

        // ジャンル一覧画面に戻る
        return redirect()->route('genres.index');

    }

    public function genresEdit(Genre $genre)
    {
        return view('genres.edit', compact('genre'));

    }

    public function genresUpdate(GenreRequest $request, Genre $genre)
    {

        $validated = $request->validated();

        $genre->update($validated);

        return redirect()->route('genres.index');

    }

    public function genresDestroy(Genre $genre)
    {

        // そのジャンルに紐付く書籍数が0冊の場合だけ、そのジャンルは削除できる。
        // そのジャンルに紐付く書籍数が1冊以上ある場合は、そのジャンルは削除できない。

        if ($genre->books()->count() === 0) {

            $genre->delete();

            return redirect()->route('genres.index')
                ->with('success', '削除に成功しました。');

        }

        // ジャンル一覧画面に戻る

        return redirect()->route('genres.index')
            ->with('error', 'そのジャンルは書籍が紐づいてるため削除できません。');

    }

    public function favoritesToggle(Book $book)
    {
        $user = Auth::user();

        if ($user->favoriteBooks()->where('book_id', $book->id)->exists()) {
            $user->favoriteBooks()->detach($book->id);
        } else {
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

        // メソッド呼び出し（）で毎回DBに直接確認する
        if ($user->likedReviews()->where('review_id', $reviewId)->exists()) {
            $user->likedReviews()->detach($reviewId);
        } else {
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

        // 削除ボタンを押して、自分のレビューを削除する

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

    public function rankingIndex()
    {

        // withAvg()メソッドで「平均評価」を追加属性に加えたコレクションを取得する

        $books = Book::withAvg('reviews', 'rating')->get();

        // レビューがある書籍（=評価がついてる書籍）だけ残す
        // レビューがない書籍（=評価がついてない書籍）は除外する

        $reviewedBooks = $books->reject(function ($value) {

            return $value->reviews_avg_rating === null;

        });

        // 平均評価を降順に並べ替える

        $sortedBooks = $reviewedBooks
            ->sortByDesc('reviews_avg_rating')
            ->values();

        // 上位10冊だけ残す
        // キーが9より上だったら除外する

        $rankedBooks = $sortedBooks->reject(function ($value, $key) {

            return $key > 9;

        });

        return view('ranking.index', compact('rankedBooks'));

    }
}
