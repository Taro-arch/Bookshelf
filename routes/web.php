<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;





//書籍一覧画面
Route::get('/', [BookController::class, 'booksIndex'])
    ->name('books.index');


//書籍登録画面
Route::get('/books/create', [BookController::class, 'booksCreate'])
    ->middleware('auth')
    ->name('books.create');


//書籍登録画面の登録ボタン
Route::post('/books', [BookController::class, 'booksStore'])
    ->middleware('auth')
    ->name('books.store');


//書籍詳細画面を表示する
Route::get('/books/{book}', [BookController::class, 'booksShow'])
    ->name('books.show');


//書籍詳細画面の削除ボタン
Route::delete('/books/{book}', [BookController::class, 'booksDestroy'])
    ->middleware('auth')
    ->name('books.destroy');


//書籍編集画面の更新ボタン
Route::put('/books/{book}', [BookController::class, 'booksUpdate'])
    ->middleware('auth')
    ->name('books.update');


//書籍詳細画面にて、お気に入りボタンを押す
Route::post('/books/{book}/favorites', [BookController::class, 'favoritesToggle'])
    ->middleware('auth')
    ->name('favorites.toggle');


//書籍詳細画面にて、「投稿する」ボタンを押すと、レビューが追加される
Route::post('/books/{book}/reviews', [BookController::class, 'reviewsStore'])
    ->middleware('auth')
    ->name('reviews.store');


//書籍詳細画面の編集ボタン
Route::get('/books/{book}/edit', [BookController::class, 'booksEdit'])
    ->middleware('auth')
    ->name('books.edit');











//ナビゲーション お気に入り書籍を表示する
Route::get('/favorites', [BookController::class, 'favoritesIndex'])
    ->middleware('auth')
    ->name('favorites.index');








//ナビゲーションバー「ジャンル管理」
Route::get('/genres', [BookController::class, 'genresIndex'])
    ->middleware('auth')
    ->name('genres.index');

//ジャンル登録画面に遷移する
Route::get('/genres/create', [BookController::class, 'genresCreate'])
    ->middleware('auth')
    ->name('genres.create');

//ジャンル登録する
Route::post('/genres', [BookController::class, 'genresStore'])
    ->middleware('auth')
    ->name('genres.store');

//ジャンル詳細画面に遷移する
Route::get('/genres/{genre}', [BookController::class, 'genresShow'])
    ->middleware('auth')
    ->name('genres.show');

//ジャンル編集画面に遷移する
Route::get('/genres/{genre}/edit', [BookController::class, 'genresEdit'])
    ->middleware('auth')
    ->name('genres.edit');

//ジャンルを更新する
Route::put('/genres/{genre}', [BookController::class, 'genresUpdate'])
    ->middleware('auth')
    ->name('genres.update');


//ジャンルを削除する
Route::delete('/genres/{genre}', [BookController::class, 'genresDestroy'])
    ->middleware('auth')
    ->name('genres.destroy');







//ランキング一覧を表示する
Route::get('/ranking', [BookController::class, 'rankingIndex'])
    ->name('ranking.index');










//書籍詳細画面にて、「いいね」ボタンを押す
Route::post('/reviews/{review}/like', [BookController::class, 'reviewsLike'])
    ->middleware('auth')
    ->name('reviews.like');

//書籍詳細画面のレビュー編集ボタン
Route::get('/reviews/{review}/edit', [BookController::class, 'reviewsEdit'])
    ->middleware('auth')
    ->name('reviews.edit');

//書籍詳細画面のレビュー削除ボタン
Route::delete('/reviews/{review}', [BookController::class, 'reviewsDelete'])
    ->middleware('auth')
    ->name('reviews.destroy');

//書籍詳細画面のレビューを更新する
Route::put('/reviews/{review}', [BookController::class, 'reviewsUpdate'])
    ->middleware('auth')
    ->name('reviews.update');











