<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookRequest;
use App\Http\Resources\BookResource;
use App\Http\Resources\BookShowResource;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $keyword = $request->input('keyword');
        $genreId = $request->input('genre_id');

        $books = Book::with('genres')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->when($request->filled('keyword'), function ($query) use ($keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('title', 'LIKE', "%{$keyword}%")
                        ->orWhere('author', 'LIKE', "%{$keyword}%");
                });
            })
            ->when($request->filled('genre_id'), function ($query) use ($genreId) {
                $query->whereHas('genres', function ($q) use ($genreId) {
                    $q->where('genres.id', $genreId);
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return BookResource::collection($books);
    }

    public function show(Book $book)
    {
        $book->load(['genres', 'reviews.user']);

        return new BookShowResource($book);
    }

    public function store(BookRequest $request)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated, $request) {
            $genreIds = $validated['genres'];
            unset($validated['genres']);

            $validated['user_id'] = $request->user()->id;

            $book = Book::create($validated);
            $book->genres()->sync($genreIds);

            return response()->json([
                'message' => '書籍を登録しました',
                'book' => $book->load('genres'),
            ], 201, [], JSON_UNESCAPED_UNICODE);
        });
    }

    public function update(BookRequest $request, Book $book)
    {
        $validated = $request->validated();

        $genreIds = $validated['genres'];
        unset($validated['genres']);

        $book->update($validated);

        $book->genres()->sync($genreIds);

        return response()->json([
            'message' => '書籍を更新しました',
            'book' => $book->load('genres'),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return response()->json([
            'message' => '書籍を削除しました',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
