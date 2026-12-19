<?php

namespace App\Http\Controllers;

use App\Models\ReadingPlan;
use App\Models\Review;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * マイ読書レポート画面の表示
     */
    public function index(): View
    {
        // ログインユーザーのレビューを取得する
        $reviews = Review::where('user_id', auth()->id());

        // 読了した書籍のユニーク冊数を取得
        $booksRead = ReadingPlan::where('user_id', auth()->id())
            ->where('status', 'completed')
            ->distinct('book_id')
            ->count('book_id');

        // 基本サマリー
        $summary = [
            'total_reviews' => $reviews->count(),
            'books_read' => $booksRead,
            'average_rating' => $reviews->avg('rating') ?? 0,
        ];

        // 評価分布
        $ratingDistribution = collect();

        for ($rating = 1; $rating <= 5; $rating++) {
            $ratingDistribution->push(
                (clone $reviews)
                    ->where('rating', $rating)
                    ->count()
            );
        }

        // 高評価書籍TOP5
        $topRatedBooks = (clone $reviews)
            ->where('rating', '>=', 4)
            ->with('book')
            ->orderByDesc('rating')
            ->take(5)
            ->get()
            ->map(function ($review) {
                return [
                    'id' => $review->book->id,
                    'title' => $review->book->title,
                    'author' => $review->book->author,
                    'rating' => $review->rating,
                ];
            });

        // ジャンル別評価傾向 TOP5
        $genreRatings = (clone $reviews)
            ->with('book.genres')
            ->get()
            ->flatMap(function ($review) {
                return $review->book->genres->map(function ($genre) use ($review) {
                    return [
                        'id' => $genre->id,
                        'name' => $genre->name,
                        'rating' => $review->rating,
                    ];
                });
            })
            ->groupBy('id')
            ->map(function ($ratings) {
                return [
                    'id' => $ratings->first()['id'],
                    'name' => $ratings->first()['name'],
                    'count' => $ratings->count(),
                    'average_rating' => $ratings->avg('rating'),
                ];
            })
            ->sortByDesc('average_rating')
            ->take(5)
            ->values();

        $stats = [
            'summary' => $summary,
            'rating_distribution' => $ratingDistribution,
            'top_rated_books' => $topRatedBooks,
            'genre_ratings' => $genreRatings,
        ];

        return view('reports.index', compact('stats'));
    }
}
