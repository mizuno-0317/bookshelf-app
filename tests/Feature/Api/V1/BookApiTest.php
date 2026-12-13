<?php

namespace Tests\Feature\Api\v1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     * 書籍一覧を取得することができ、
     * 10件ずつページねーとされる
     */
    public function 書籍一覧を取得することができ、10件ずつページネートされる(): void
    {
        // Arrange
        $this->seed();

        // Act
        $response = $this->getJson('/api/v1/books');

        // Assert
        $response->assertOk();
        $response->assertJsonCount(10, 'data');
    }

    /**
     * @test
     * キーワード検索で書籍を取得できる
     */
    public function キーワード検索で書籍を取得できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::where('email', 'takahashi@example.com')->firstOrFail();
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
        $response = $this->getJson('/api/v1/books?keyword=Laravel');

        // Assert
        $response->assertOk();
        $response->assertJsonFragment([
            'title' => 'Laravel入門',
        ]);
        $response->assertJsonMissing([
            'title' => 'PHP入門',
        ]);
    }

    /**
     * @test
     * ジャンル検索で書籍を取得できる
     */
    public function ジャンル検索で書籍を取得できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::where('email', 'takahashi@example.com')->firstOrFail();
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
        $response = $this->getJson("/api/v1/books?genre_id={$genre1->id}");

        // Assert
        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $genre1->id,
            'name' => 'テストジャンル1',
        ]);

        $response->assertJsonMissing([
            'name' => 'テストジャンル2',
        ]);
    }

    /**
     * @test
     * 書籍詳細を取得できる
     */
    public function 書籍詳細を取得できる(): void
    {
        // Arrange
        $this->seed();
        $book = Book::first();
        $genres = $book->genres;

        // Act
        $response = $this->getJson("/api/v1/books/{$book->id}");

        // Assert
        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $book->id,
            'title' => $book->title,
        ]);
        $response->assertJsonFragment([
            'id' => $genres->first()->id,
            'name' => $genres->first()->name,
        ]);

        $response->assertJsonStructure([
            'data' => [
                'reviews' => [
                    '*' => [
                        'user_name',
                        'rating',
                        'comment',
                        'created_at',
                    ],
                ],
            ],
        ]);
    }

    /**
     * @test
     * 書籍がみつからない場合は４０４エラーを返す
     */
    public function 書籍が見つからない場合は404エラーを返す(): void
    {
        // Arrange
        $this->seed();

        // Act
        $response = $this->getJson('/api/v1/books/9999999999');

        // Assert
        $response->assertNotFound();
        $response->assertJsonPath(
            'errors',
            '書籍が見つかりませんでした'
        );

    }

    /**
     * @test
     * 認証済みユーザーは正しい入力内容で登録できる
     */
    public function 認証済みユーザーは正しい入力内容で書籍を登録できる(): void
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
        $token = $user->createToken('test-Token')->plainTextToken;
        $response = $this->withToken($token)->postJson('/api/v1/books', $data);

        // Assert
        $response->assertCreated();
        $response->assertJsonFragment([
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11T00:00:00+00:00',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $this->assertDatabaseHas('books', [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        $bookId = $response->json('data.id');
        $book = Book::findOrFail($bookId);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * @test
     * 認証トークンがないユーザーは正しい入力内容でも書籍を登録できない
     */
    public function 認証トークンがないユーザーは正しい入力内容でも書籍を登録できない(): void
    {
        // Arrange
        $this->seed();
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
        $response = $this->postJson('/api/v1/books', $data);

        // Assert
        $response->assertUnauthorized();

        $this->assertDatabaseMissing('books', [
            'isbn' => '9999888877711',
        ]);

    }

    /**
     * @test
     * 認証済みユーザーでも入力が不正な場合は書籍を登録することはできない
     */
    public function 認証済みユーザーでも入力が不正な場合は書籍を登録することはできない(): void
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
        $token = $user->createToken('test-token')->plainTextToken;
        $response = $this->withToken($token)->postJson('/api/v1/books', $data);

        // Assert
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['title']);
        $response->assertJsonPath(
            'errors.title.0',
            'タイトルを入力してください'
        );

        $this->assertDatabaseMissing('books', [
            'isbn' => '9999888877711',
        ]);

    }

    /**
     * @test
     * 認証済みのユーザーは正しい入力内容で自身の書籍を更新できる
     */
    public function 認証済みのユーザは正しい入力内容で自身の書籍を更新できる(): void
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
            'published_date' => '2026-01-10',
            'isbn' => '2222333344445',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $token = $user->createToken('test-token')->plainTextToken;
        $response = $this->withToken($token)->putJson("/api/v1/books/{$book->id}", $data);

        // Assert
        $response->assertOk();
        $response->assertJsonFragment([
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-01-10T00:00:00+00:00',
            'isbn' => '2222333344445',
            'description' => '更新説明',
        ]);

        $response->assertJsonFragment([
            'id' => $genre->id,
            'name' => $genre->name,
        ]);

        $this->assertDatabaseHas('books', [
            'title' => '更新書籍',
            'author' => '更新著者',
            'published_date' => '2026-01-10',
            'isbn' => '2222333344445',
            'description' => '更新説明',
        ]);

        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * @test
     * 正しい入力内容でも自身が登録した書籍以外は更新できない
     */
    public function 正しい入力内容でも自身が登録した書籍以外は更新できない(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $anotherUser = User::factory()->create();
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
            'published_date' => '2026-01-10',
            'isbn' => '2222333344445',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $token = $anotherUser->createToken('test-token')->plainTextToken;
        $response = $this->withToken($token)->putJson("/api/v1/books/{$book->id}", $data);

        // Assert
        $response->assertForbidden();
        $response->assertJson([
            'message' => '編集の権限がありません',
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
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
     * @test
     * 未認証ユーザーは正しい入力内容でも書籍を更新できない
     */
    public function 未認証ユーザーは正しい入力内容でも書籍を更新できない(): void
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
            'published_date' => '2026-01-10',
            'isbn' => '2222333344445',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $response = $this->putJson("/api/v1/books/{$book->id}", $data);

        // Assert
        $response->assertUnauthorized();

        // 書籍の情報が更新されていないこと
        $this->assertDatabaseHas('books', [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        // ジャンルの紐付きが残っていること
        $this->assertDatabaseHas('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);
    }

    /**
     * @test
     * 認証済みユーザーでも不正ない入力ないよでは書籍を更新できない
     */
    public function 認証済みユーザーでも不正な入力内容では書籍を更新はできない(): void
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
            'published_date' => '2026-01-10',
            'isbn' => '22223333444459999',
            'genres' => [$genre->id],
            'description' => '更新説明',
        ];

        // Act
        $token = $user->createToken('test-token')->plainTextToken;
        $response = $this->withToken($token)->putJson("/api/v1/books/{$book->id}", $data);

        // Assert
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['isbn']);
        $response->assertJsonPath(
            'errors.isbn.0',
            'ISBN番号の入力が正しくありません'
        );

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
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

    /** @test */
    public function 認証ユーザーは自身の登録した書籍を削除できる(): void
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
        $token = $user->createToken('test-token')->plainTextToken;
        $response = $this->withToken($token)->deleteJson("/api/v1/books/{$book->id}");

        // Assert
        $response->assertNoContent();
        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);

        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ]);

    }

    /**
     * @test
     * 未認証ユーザーは書籍の削除ができない
     */
    public function 未認証ユーザーは書籍の削除ができない(): void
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
        $response = $this->deleteJson("/api/v1/books/{$book->id}");

        // Assert
        $response->assertUnauthorized();
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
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
     * @test
     * 自身の登録した書籍以外は削除できない
     */
    public function 自身の登録した書籍以外は削除できない(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();
        $anotherUser = User::factory()->create();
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
        $token = $anotherUser->createToken('test-token')->plainTextToken;
        $response = $this->withToken($token)->deleteJson("/api/v1/books/{$book->id}");

        // Assert
        $response->assertForbidden();
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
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
}
