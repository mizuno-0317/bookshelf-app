<?php

namespace App\Http\Controllers;

use App\Http\Requests\IsbnSearchRequest;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BookController extends Controller
{
    /**
     * 書籍一覧の表示
     * キーワード・ジャンルでの検索機能
     * 作成日時、タイトル、ランキングでのソート
     */
    public function index(Request $request): View
    {
        // URLから検索条件を取得
        $keyword = $request->query('keyword');
        $genre = $request->query('genre');
        $sort = $request->query('sort');

        // 書籍の検索クエリを作成
        $query = Book::query()->with(['genres']);

        /**
         * ジャンル検索
         */
        if ($request->filled('genre')) {
            $query->whereHas('genres', function ($q) use ($genre) {
                $q->where('genres.id', $genre);
            });
        }

        /**
         * キーワード検索
         */
        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        /**
         * ソート
         */
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;

            case 'title':
                $query->orderBy('title', 'asc');
                break;

            case 'rating':
                $query->orderByRaw('
                    CASE WHEN(
                        SELECT COUNT(*)
                        FROM reviews
                        WHERE reviews.book_id = books.id
                    ) = 0 THEN 1 ELSE 0 END ASC
                ');

                $query->withAvg('reviews', 'rating')
                    ->orderBy('reviews_avg_rating', 'desc');
                break;

            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        // 書籍一覧を取得
        $books = $query->paginate(10)
            ->withQueryString();

        // ジャンル一覧を取得
        $genres = Genre::all();

        return view('books.index', compact('books', 'genres'));
    }

    /**
     * 書籍登録画面表示（認証あり）
     */
    public function create(): View
    {
        $genres = Genre::all();
        $bookGenreIds = [];

        return view('books.create', compact('genres', 'bookGenreIds'));
    }

    /**
     * ISBN検索
     *
     * @param  string  $isbn  ISBN番号
     */
    public function searchByIsbn(IsbnSearchRequest $request): JsonResponse
    {
        $isbn = $request->route('isbn');

        // Google Books APIにISBNを渡して検索する
        $response = Http::get('https://www.googleapis.com/books/v1/volumes', [
            'q' => 'isbn:'.$isbn,
            'key' => config('services.google_books.key'),
        ]);

        // APIとの通信に失敗した場合
        if (! $response->successful()) {
            return response()->json([
                'error' => '書籍の取得に失敗しました',
            ], $response->status());
        }

        // Google Books APIから取得したデータ
        $items = $response->json('items', []);

        // 該当する書籍が見つからなかった場合
        if (empty($items)) {
            return response()->json([
                'error' => '該当する書籍が見つかりませんでした',
            ], 404);
        }
        // 書籍情報を取り出す
        $volumeInfo = $items[0]['volumeInfo'];

        // 必要な情報だけをJsonで返す
        return response()->json([
            'title' => $volumeInfo['title'] ?? '',
            'author' => implode(',', $volumeInfo['authors'] ?? []),
            'published_date' => $volumeInfo['publishedDate'] ?? '',
            'description' => $volumeInfo['description'] ?? '',
            'image_url' => $volumeInfo['imageLinks']['thumbnail'] ?? '',
        ]);
    }

    /**
     * 書籍登録処理（認証あり）
     *
     * @param  StoreBookRequest  $request  書籍登録リクエスト
     */
    public function store(StoreBookRequest $request): RedirectResponse
    {
        // バリデーション済みのデータを取得
        $validated = $request->validated();

        // ジャンルIDを取得し、データから除外する
        $genreIds = $validated['genres'];
        unset($validated['genres']);

        // ログインユーザーを紐づけて、書籍を登録する
        $book = $request->user()->books()->create($validated);

        // ジャンルのデータを紐付ける
        $book->genres()->sync($genreIds);

        return redirect()->route('books.show', $book);

    }

    /**
     * 詳細画面の表示
     */
    public function show(Book $book): View
    {
        return view('books.show', compact('book'));
    }

    /**
     * 編集画面の表示
     */
    public function edit(Book $book): View
    {
        $this->authorize('edit', $book);
        $genres = Genre::all();

        return view('books.edit', compact('book', 'genres'));

    }

    /**
     * 書籍更新
     *
     * @param  UpdateBookRequest  $request  書籍更新リクエスト
     * @param  Book  $book  更新対象の書籍
     */
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->authorize('update', $book);
        $validated = $request->validated();

        $genreIds = $validated['genres'];
        unset($validated['genres']);

        $book->update($validated);
        $book->genres()->sync($genreIds);

        return redirect()->route('books.show', $book);

    }

    /**
     * 書籍の削除
     *
     * @param  Book  $book  削除対象の書籍
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);
        $book->delete();

        return redirect()->route('books.index');
    }
}
