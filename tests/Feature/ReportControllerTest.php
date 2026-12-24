<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\Genre;
use App\Models\ReadingPlan;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ログインユーザーはマイ読書レポート画面を表示できる
     */
    public function test_ログインユーザーはマイ読書レポート画面を表示できる(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->ActingAs($user)
            ->get(route('reports.index'));

        // Assert
        $response->assertOk();
        $response->assertViewIs('reports.index');
        $response->assertViewHas('stats');
    }

    /**
     * 未ログインユーザーはマイ読書レポート画面を表示できない
     */
    public function test_未ログインユーザーはマイ読書レポート画面を表示できない(): void
    {
        // Arrange

        // Act
        $response = $this->get(route('reports.index'));

        // Assert
        $response->assertRedirect(route('login'));

    }

    /**
     * マイ読書レポートに基本サマリーが正しく表示される
     */
    public function test_基本サマリーが正しく集計される(): void
    {
        // Arrange
        $user = User::factory()->create();

        // 書籍を３冊作成
        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => 'テスト著者',
            'isbn' => '9780000000001',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => 'テスト著者',
            'isbn' => '9780000000002',
        ]);

        $book3 = Book::create([
            'user_id' => $user->id,
            'title' => 'Java入門',
            'author' => 'テスト著者',
            'isbn' => '9780000000003',
        ]);

        // レビューを3件作成（評価は5・4・3）
        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'rating' => 5,
        ]);

        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book2->id,
            'rating' => 4,
        ]);

        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book3->id,
            'rating' => 3,
        ]);

        // 読了した書籍を2冊登録
        ReadingPlan::factory()
            ->for($user)
            ->for($book1)
            ->create([
                'status' => ReadingPlanStatus::Completed,
                'completed_at' => now(),
            ]);

        ReadingPlan::factory()
            ->for($user)
            ->for($book2)
            ->create([
                'status' => ReadingPlanStatus::Completed,
                'completed_at' => now(),
            ]);

        // Act
        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        // Assert
        $response->assertOk();

        $response->assertViewHas('stats', function ($stats) {
            $this->assertSame(3, $stats['summary']['total_reviews']);
            $this->assertSame(2, $stats['summary']['books_read']);
            $this->assertEquals(4.0, $stats['summary']['average_rating']);

            return true;
        });
    }

    /**
     * 評価分布が正しく集計される
     */
    public function test_評価分布が正しく集計される(): void
    {
        // Arrange
        $user = User::factory()->create();

        // 書籍を5冊作成
        $books = collect();

        for ($i = 1; $i <= 5; $i++) {
            $books->push(Book::create([
                'user_id' => $user->id,
                'title' => "テスト書籍{$i}",
                'author' => 'テスト著者',
                'isbn' => '978000000000'.$i,
            ]));
        }

        // 評価5を2件、評価4・3・1をそれぞれ1件登録
        $ratings = [5, 5, 4, 3, 1];

        foreach ($ratings as $index => $rating) {
            Review::factory()->create([
                'user_id' => $user->id,
                'book_id' => $books[$index]->id,
                'rating' => $rating,
            ]);
        }

        // Act：レポート画面にアクセス
        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        // Assert：評価分布が正しく集計されていることを確認
        $response->assertOk();

        $response->assertViewHas('stats', function ($stats) {
            $this->assertSame(
                [1, 0, 1, 1, 2],
                $stats['rating_distribution']->all()
            );

            return true;
        });
    }

    /**
     * 高評価書籍TOP5が正しく取得される
     */
    public function test_高評価書籍が評価順に最大5件取得される(): void
    {
        // Arrange：テストデータを準備
        $user = User::factory()->create();

        // 8冊の評価を準備（評価4以上が6冊）
        $ratings = [5, 4, 3, 5, 4, 2, 5, 4];

        foreach ($ratings as $index => $rating) {
            $book = Book::create([
                'user_id' => $user->id,
                'title' => 'テスト書籍'.($index + 1),
                'author' => 'テスト著者',
                'isbn' => '978000000'.str_pad($index + 1, 4, '0', STR_PAD_LEFT),
            ]);

            Review::factory()->create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'rating' => $rating,
            ]);
        }

        // Act：レポート画面にアクセス
        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        // Assert：高評価書籍TOP5を確認
        $response->assertOk();

        $response->assertViewHas('stats', function ($stats) {
            $topRatedBooks = $stats['top_rated_books'];

            // 最大5件であること
            $this->assertCount(5, $topRatedBooks);

            // すべて評価4以上であること
            $this->assertTrue(
                $topRatedBooks->every(fn ($book) => $book['rating'] >= 4)
            );

            // 評価の高い順であること
            $ratings = $topRatedBooks->pluck('rating')->all();

            $this->assertSame(
                [5, 5, 5, 4, 4],
                $ratings
            );

            return true;
        });
    }

    /**
     * ジャンル別評価傾向TOP5が正しく集計される
     */
    public function test_ジャンル別評価傾向が平均評価の高い順に取得される(): void
    {
        // Arrange：テストデータを準備
        $user = User::factory()->create();

        // ジャンルを3つ作成
        $fantasy = Genre::create(['name' => 'ファンタジー']);
        $mystery = Genre::create(['name' => 'ミステリー']);
        $business = Genre::create(['name' => 'ビジネス']);

        // 書籍を作成
        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'ミステリー入門',
            'author' => 'テスト著者',
            'isbn' => '9780000000101',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'ファンタジー入門',
            'author' => 'テスト著者',
            'isbn' => '9780000000102',
        ]);

        $book3 = Book::create([
            'user_id' => $user->id,
            'title' => 'ファンタジー応用',
            'author' => 'テスト著者',
            'isbn' => '9780000000103',
        ]);

        $book4 = Book::create([
            'user_id' => $user->id,
            'title' => 'ビジネス入門',
            'author' => 'テスト著者',
            'isbn' => '9780000000104',
        ]);

        // 書籍にジャンルを紐づける
        $book1->genres()->attach($mystery->id);
        $book2->genres()->attach($fantasy->id);
        $book3->genres()->attach($fantasy->id);
        $book4->genres()->attach($business->id);

        // レビューを作成
        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'rating' => 5,
        ]);

        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book2->id,
            'rating' => 5,
        ]);

        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book3->id,
            'rating' => 3,
        ]);

        Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book4->id,
            'rating' => 3,
        ]);

        // Act：レポート画面にアクセス
        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        // Assert：ジャンル別評価傾向を確認
        $response->assertOk();

        $response->assertViewHas('stats', function ($stats) {
            $genreRatings = $stats['genre_ratings'];

            // ジャンルが3つ取得できている
            $this->assertCount(3, $genreRatings);

            // 平均評価の高い順に並んでいる
            $this->assertSame(
                ['ミステリー', 'ファンタジー', 'ビジネス'],
                $genreRatings->pluck('name')->all()
            );

            // ファンタジーの平均評価は4.0
            $fantasy = $genreRatings->firstWhere('name', 'ファンタジー');

            $this->assertEquals(4.0, $fantasy['average_rating']);
            $this->assertSame(2, $fantasy['count']);

            return true;
        });
    }
}
