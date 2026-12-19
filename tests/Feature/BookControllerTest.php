<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍一覧が取得でき、かつ10件ずつページネートされる
     *
     * @test
     */
    public function 書籍一覧が取得でき、尚且つ10件ずつページネートされる(): void
    {
        // Arrange
        $this->seed();

        // Act
        $response = $this->get(route('books.index'));

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('books');

        $books = $response->viewData('books');
        $this->assertCount(10, $books->items());
    }

    /**
     * ユーザーも書籍一覧の取得ができ、尚且つ10件ずつでページネートされる
     *
     * @test
     */
    public function ユーザーも書籍一覧の取得ができ、尚且つ10件ずつでページネートされる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();

        // Act
        $response = $this->actingAs($user)->get(route('books.index'));

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('books');

        $books = $response->viewData('books');
        $this->assertCount(10, $books->items());
    }

    /**
     * キーワード検索で書籍を取得できる
     *
     * @test
     */
    public function キーワード検索で書籍を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
        ]);
        $user = User::first();
        $genre = Genre::first();

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => '説明',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '佐藤太郎',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877722',
            'description' => '説明',
        ]);

        $book1->genres()->attach($genre->id);
        $book2->genres()->attach($genre->id);

        // Act
        $response = $this->get(route('books.index', [
            'keyword' => 'Laravel入門',
        ]));

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('books', function ($books) {
            return $books->contains('title', 'Laravel入門')
                && ! $books->contains('title', 'PHP入門');
        });
    }

    /**
     * ジャンル検索で書籍を取得できる
     *
     * @test
     */
    public function ジャンル検索で書籍を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
        ]);
        $user = User::first();
        $genre1 = Genre::create([
            'name' => 'テストジャンル1',
        ]);
        $genre2 = Genre::create([
            'name' => 'テストジャンル2',
        ]);

        $genre1Id = $genre1->id;
        $genre2Id = $genre2->id;

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => '説明',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '佐藤太郎',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877722',
            'description' => '説明',
        ]);

        $book1->genres()->attach($genre1Id);
        $book2->genres()->attach($genre2Id);

        // Act
        $response = $this->get(route('books.index', [
            'genre' => $genre1Id,
        ]));

        // Assert
        $response->assertStatus(200);
        $response->assertViewHas('books', function ($books) {
            return $books->contains('title', 'Laravel入門')
                && ! $books->contains('title', 'PHPテスト入門');
        });
    }

    /**
     * デフォルトでは作成日時の新しい順に書籍が取得される
     *
     * @test
     */
    public function デフォルトでは作成日時の新しい順に書籍が取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
        ]);
        $user = User::first();
        $genre = Genre::first();

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => '説明',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '佐藤太郎',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877722',
            'description' => '説明',
        ]);

        $book3 = Book::create([
            'user_id' => $user->id,
            'title' => 'Java入門',
            'author' => '田中一',
            'published_date' => '2000-3-10',
            'isbn' => '6666888877711',
            'description' => '説明',
        ]);

        $book1->genres()->attach($genre->id);
        $book2->genres()->attach($genre->id);
        $book3->genres()->attach($genre->id);

        $book1->created_at = now()->subDays(3);
        $book1->save();

        $book2->created_at = now()->subDays(2);
        $book2->save();

        $book3->created_at = now()->subDay();
        $book3->save();

        // Act
        $response = $this->get(route('books.index'));

        // Assert
        $response->assertStatus(200);

        $response->assertViewHas('books', function ($books) {
            return $books->pluck('title')->values()->toArray()
                === ['Java入門', 'PHP入門', 'Laravel入門'];
        });
    }

    /**
     * 作成日時の古い順に書籍を取得できる
     *
     * @test
     */
    public function 作成日時の古い順に書籍を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
        ]);
        $user = User::first();
        $genre = Genre::first();

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => '説明',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '佐藤太郎',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877722',
            'description' => '説明',
        ]);

        $book3 = Book::create([
            'user_id' => $user->id,
            'title' => 'Java入門',
            'author' => '田中一',
            'published_date' => '2000-3-10',
            'isbn' => '6666888877711',
            'description' => '説明',
        ]);

        $book1->genres()->attach($genre->id);
        $book2->genres()->attach($genre->id);
        $book3->genres()->attach($genre->id);

        $book1->created_at = now()->subDays(3);
        $book1->save();

        $book2->created_at = now()->subDays(2);
        $book2->save();

        $book3->created_at = now()->subDay();
        $book3->save();

        // Act
        $response = $this->get(route('books.index', [
            'sort' => 'oldest',
        ]));

        // Assert
        $response->assertStatus(200);

        $response->assertViewHas('books', function ($books) {
            return $books->pluck('title')->values()->toArray()
                === ['Laravel入門', 'PHP入門', 'Java入門'];
        });
    }

    /**
     * タイトル順に書籍を取得できる
     *
     * @test
     */
    public function タイトル順に書籍を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
        ]);
        $user = User::first();
        $genre = Genre::first();

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => '説明',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '佐藤太郎',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877722',
            'description' => '説明',
        ]);

        $book3 = Book::create([
            'user_id' => $user->id,
            'title' => 'Java入門',
            'author' => '田中一',
            'published_date' => '2000-3-10',
            'isbn' => '6666888877711',
            'description' => '説明',
        ]);

        $book1->genres()->attach($genre->id);
        $book2->genres()->attach($genre->id);
        $book3->genres()->attach($genre->id);

        // Act
        $response = $this->get(route('books.index', [
            'sort' => 'title',
        ]));

        // Assert
        $response->assertStatus(200);

        $response->assertViewHas('books', function ($books) {
            return $books->pluck('title')->values()->toArray()
                === ['Java入門', 'Laravel入門', 'PHP入門'];
        });
    }

    /**
     * 評価が高い順で書籍を取得できる
     *
     * @test
     */
    public function 評価が高い順で書籍を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
        ]);
        $user = User::first();
        $genre = Genre::first();

        $book1 = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => '説明',
        ]);

        $book2 = Book::create([
            'user_id' => $user->id,
            'title' => 'PHP入門',
            'author' => '佐藤太郎',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877722',
            'description' => '説明',
        ]);

        $book3 = Book::create([
            'user_id' => $user->id,
            'title' => 'Java入門',
            'author' => '田中一',
            'published_date' => '2000-3-10',
            'isbn' => '6666888877711',
            'description' => '説明',
        ]);

        $book4 = Book::create([
            'user_id' => $user->id,
            'title' => 'Ruby入門',
            'author' => '鈴木次郎',
            'published_date' => '2000-12-15',
            'isbn' => '6666999988811',
            'description' => '説明',
        ]);

        $book1->genres()->attach($genre->id);
        $book2->genres()->attach($genre->id);
        $book3->genres()->attach($genre->id);
        $book4->genres()->attach($genre->id);

        $books = [
            $book1,
            $book2,
            $book3,
        ];

        $ratings = [3, 5, 4];

        foreach ($books as $key => $book) {
            $book->reviews()->create([
                'user_id' => $user->id,
                'rating' => $ratings[$key],
                'comment' => 'テストレビュー',
            ]);
        }

        // Act
        $response = $this->get(route('books.index', [
            'sort' => 'rating',
        ]));

        // Assert
        $response->assertStatus(200);

        $response->assertViewHas('books', function ($books) {
            return $books->pluck('title')->values()->toArray()
                === ['PHP入門', 'Java入門', 'Laravel入門', 'Ruby入門'];
        });
    }

    /**
     * 書籍情報の詳細を取得できる
     *
     *  @test
     */
    public function 書籍の詳細を取得できる(): void
    {
        // Arrange
        $this->seed();
        $book = Book::first();

        // Act
        $response = $this->get(route('books.show', $book));

        // Assert
        $response->assertStatus(200);
        $response->assertViewIs('books.show');
        $response->assertViewHas('book', $book);
    }

    /**
     * ユーザーは書籍の詳細が取得できる
     *
     * @test
     */
    public function ユーザーは書籍の詳細が取得できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $book = Book::first();

        // Act
        $response = $this->actingAs($user)->get(route('books.show', $book));

        // Assert
        $response->assertStatus(200);
        $response->assertViewIs('books.show');
        $response->assertViewHas('book', $book);
    }

    /**
     * ユーザーは正しい入力で書籍を登録できる
     *
     * @test
     */
    public function ユーザーは正しい入力で書籍を登録できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $genre = Genre::first();
        $data = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $response = $this->actingAs($user)->post(route('books.store'), $data);

        // Assert
        $response->assertSessionHasNoErrors();
        $book = Book::where('isbn', '9999888877711')->firstOrFail();
        $response->assertRedirect(route('books.show', $book));
        $this->assertDatabaseHas('books', [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * 未ログインユーザーは書籍登録できない
     *
     * @test
     */
    public function 未ログインユーザーは書籍登録できない(): void
    {
        // Arrange
        $this->seed();
        $genre = Genre::first();
        $data = [
            'title' => ' テスト書籍 ',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'genres' => $genre->id,
            'description' => 'テストの説明',
        ];

        // Act
        $response = $this->post(route('books.store'), $data);

        // Assert
        $response->assertRedirect(route('login'));
        $this->assertDatabaseMissing('books', [
            'isbn' => '9999888877711',
        ]);
    }

    /**
     * 入力が不正だと書籍を登録することはできない
     *
     * @test
     */
    public function 入力が不正だと書籍を登録することはできない(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $genre = Genre::first();
        $data = [
            'title' => '',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('books.create'))
            ->post(route('books.store'), $data);

        // Assert
        $response->assertSessionHasErrors('title');
        $response->assertRedirect(route('books.create'));
        $this->assertDatabaseMissing('books', [
            'isbn' => '9999888877711',
        ]);

    }

    /**
     * 複数登録されたジャンルを正しく取得できる
     *
     *  @test
     */
    public function 複数登録されたジャンルを正しく取得できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $genres = Genre::whereIn('name', ['小説', '歴史'])->get();

        $data = [
            'title' => ' テスト書籍 ',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'genres' => $genres->pluck('id')->toArray(),
            'description' => 'テストの説明',
        ];

        // Act
        $response = $this->actingAs($user)->post(route('books.store'), $data);

        // Assert
        $book = Book::where('isbn', '9999888877711')->firstOrFail();

        $response->assertSessionHasNoErrors();

        foreach ($genres as $genre) {
            $this->assertDatabaseHas('book_genre', [
                'book_id' => $book->id,
                'genre_id' => $genre->id,
            ]);
        }
    }

    /**
     * ユーザーは自身で登録した書籍については正しい入力で書籍を更新できる
     *
     * @test
     */
    public function ユーザーは自身で登録した書籍については正しい入力で書籍を更新できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $genre = Genre::first();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $book->genres()->attach($genre->id);

        $data = [
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-1-10',
            'isbn' => '2222333344445',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $response = $this->actingAs($user)->put(route('books.update', $book), $data);

        // Assert
        $book = Book::where('isbn', '2222333344445')->firstOrFail();
        $response->assertRedirect(route('books.show', $book));
        $this->assertDatabaseHas('books', [
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-1-10',
            'isbn' => '2222333344445',
            'description' => '更新説明',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * ユーザーは自身で登録した書籍以外は更新できない
     *
     * @test
     */
    public function ユーザーは自身で登録した書籍以外は更新できない(): void
    {
        // Arrange
        $this->seed();
        $user1 = User::first();
        $user2 = User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $genre = Genre::first();

        $book = Book::create([
            'user_id' => $user1->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);
        $book->genres()->attach($genre->id);

        $data = [
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-1-10',
            'isbn' => '2222333344445',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $response = $this->actingAs($user2)->put(route('books.update', $book), $data);

        // Assert
        $this->assertDatabaseMissing('books', [
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-1-10',
            'isbn' => '2222333344445',
            'description' => '更新説明',
        ]);

        $this->assertDatabaseHas('books', [
            'user_id' => $user1->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * ユーザーは不正な入力で書籍を更新はできない
     *
     * @test
     */
    public function ユーザーは不正な入力で書籍を更新はできない(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $genre = Genre::first();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $book->genres()->attach($genre->id);

        $data = [
            'title' => '',
            'author' => '更新著者',
            'published_date' => '2026-1-10',
            'isbn' => '2222333344445',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $response = $this->actingAs($user)->put(route('books.update', $book), $data);

        // Assert
        $response->assertSessionHasErrors('title');
        $this->assertDatabaseMissing('books', [
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-1-10',
            'isbn' => '2222333344445',
            'description' => '更新説明',
        ]);

        $this->assertDatabaseHas('books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * ユーザーは自身で登録した書籍を削除できる
     *
     *  @test
     */
    public function ユーザーは自身で登録した書籍を削除できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $genre = Genre::first();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $book->genres()->attach($genre->id);

        // Act
        $response = $this->actingAs($user)->delete(route('books.destroy', $book));

        // Assert
        $response->assertRedirect(route('books.index'));
        $this->assertDatabaseMissing('books', [
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * 自身で登録した書籍以外は削除できない
     *
     *  @test
     */
    public function 自身で登録した書籍以外は削除できない(): void
    {
        // Arrange
        $this->seed();
        $user1 = User::first();
        $user2 = User::create([
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $genre = Genre::first();

        $book = Book::create([
            'user_id' => $user1->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $book->genres()->attach($genre->id);

        // Act
        $response = $this->actingAs($user2)->delete(route('books.destroy', $book));

        // Assert
        $response->assertForbidden();
        $this->assertDatabaseHas('books', [
            'user_id' => $user1->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);
    }

    /**
     * 正しいISBNで書籍情報を取得できる
     *
     * @test
     */
    public function isb_nで書籍情報を取得できる(): void
    {
        // ログイン状態にする
        $this->actingAs(User::factory()->create());

        // ISBN番号を準備
        $isbn = '9784873115658';

        // Google Books API の疑似レスポンスを準備
        Http::fake([
            'www.googleapis.com/*' => Http::response([
                'items' => [
                    [
                        'volumeInfo' => [
                            'title' => 'Laravel入門',
                            'authors' => ['山田太郎'],
                            'publishedDate' => '2025-01-01',
                            'description' => 'Laravelの入門書です。',
                            'imageLinks' => [
                                'thumbnail' => 'https://example.com/book.jpg',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Act
        $response = $this->get(route('books.isbn', $isbn));

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'title' => 'Laravel入門',
            'author' => '山田太郎',
            'published_date' => '2025-01-01',
            'description' => 'Laravelの入門書です。',
            'image_url' => 'https://example.com/book.jpg',
        ]);

    }

    /**
     * ISBNの桁数が足りない場合
     *
     * @test
     */
    public function isb_nの桁数が足りない場合はエラーになる(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $response = $this->actingAs($user)
            ->get(route('books.isbn', ['isbn' => '123456789']));

        // Assert
        $response->assertSessionHasErrors([
            'isbn' => 'ISBNは13桁で入力してください',
        ]);

    }

    /**
     * 書籍情報の一部が存在しない場合
     *
     * @test
     */
    public function 書籍情報の一部が存在しない場合(): void
    {

        // Arrange
        // Act
        // Assert

    }

    /**
     * 該当する書籍が存在しない場合
     *
     * @test
     */
    public function 該当する書籍が存在しない場合はエラーになる(): void
    {
        // Arrange
        $user = User::factory()->create();

        Http::fake([
            'www.googleapis.com/*' => Http::response([
                'totalItems' => 0,
            ], 200),
        ]);

        // Act
        $response = $this->actingAs($user)
            ->get(route('books.isbn', ['isbn' => '0000000000000']));

        // Assert
        $response->assertNotFound()
            ->assertJson([
                'error' => '該当する書籍が見つかりませんでした',
            ]);

    }

    /**
     * Google Books APIとの通信に失敗した場合
     *
     * @test
     */
    public function google_books_ap_iとの通信に失敗した場合(): void
    {
        // Arrange
        // Act
        // Assert

    }
}
