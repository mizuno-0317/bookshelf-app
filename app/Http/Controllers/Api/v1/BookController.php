<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\IndexBookRequest;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\Api\V1\BookDetailResource;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;

class BookController extends Controller
{
    /**
     * 書籍一覧を表示する
     *
     * @param  IndexBookRequest  $request  検索条件
     * @return BookResource 書籍一覧リソース
     */
    public function index(IndexBookRequest $request)
    {

        $query = Book::query()->with(['genres']);

        /**
         * ジャンル検索
         */
        if ($request->filled('genre_id')) {
            $query->whereHas('genres', function ($q) use ($request) {
                $q->where('genres.id', $request->genre_id);
            });
        }

        /**
         * キーワード検索
         */
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        $books = $query->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->simplePaginate(10);

        return BookResource::collection($books);
    }

    /**
     * 書籍詳細表示
     *
     * @param  Book  $book  対象の書籍
     * @return BookDetailResource
     */
    public function show(Book $book)
    {
        $book->load(['genres', 'reviews.user']);

        return new BookDetailResource($book);
    }

    /**
     * 書籍新規登録
     *
     * @param  StoreBookRequest  $request  登録内容
     * @return JsonResponse
     */
    public function store(StoreBookRequest $request)
    {
        // API登録用ユーザーを取得
        $user = $request->user();

        // バリデーション済みのデータを取得
        $validated = $request->validated();

        // ジャンルIDを取得し、データから除外する
        $genreIds = $validated['genres'];
        unset($validated['genres']);

        // ログインユーザーを紐づけて、書籍を登録する
        $book = $user->books()->create($validated);

        // ジャンルのデータを紐付ける
        $book->genres()->sync($genreIds);

        $book->load(['genres', 'reviews.user']);

        return (new BookDetailResource($book))
            ->response()
            ->setStatusCode(201);

    }

    /**
     * 書籍更新
     *
     * @param  Book  $book  対象の書籍
     * @param  UpdateBookRequest  $request  更新内容
     * @return BookDetailResource
     */
    public function update(UpdateBookRequest $request, Book $book)
    {
        $this->authorize('update', $book);
        $validated = $request->validated();

        $genreIds = $validated['genres'];
        unset($validated['genres']);

        $book->update($validated);
        $book->genres()->sync($genreIds);

        $book->load(['genres', 'reviews.user']);

        return new BookDetailResource($book);

    }

    /**
     * 書籍を削除する
     *
     * @param  Book  $book  削除対象の書籍
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Book $book)
    {
        $this->authorize('delete', $book);
        $book->delete();

        return response()->json(null, 204);
    }
}
