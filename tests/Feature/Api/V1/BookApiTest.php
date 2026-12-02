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

    /** @test */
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

    /** @test */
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

    /** @test */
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

    /** @test */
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

    /** @test */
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

    /** @test */
    public function 正しい入力内容で書籍を登録できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::where('email', 'takahashi@example.com')->firstOrFail();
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
        $response = $this->actingAs($user)->postJson('/api/v1/books', $data);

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

    /** @test */
    public function 入力が不正な場合は書籍を登録することはできない(): void
    {
        // Arrange
        $this->seed();
        $user = User::where('email', 'takahashi@example.com')->firstOrFail();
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
        $response = $this->actingAs($user)->postJson('/api/v1/books', $data);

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

    /** @test */
    public function 正しい入力内容で書籍を更新できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::where('email', 'takahashi@example.com')->firstOrFail();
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
        $response = $this->actingAs($user)->putJson("/api/v1/books/{$book->id}", $data);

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

    /** @test */
    public function 不正な入力内容では書籍を更新はできない(): void
    {
        // Arrange
        $this->seed();
        $user = User::where('email', 'takahashi@example.com')->firstOrFail();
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
        $response = $this->actingAs($user)->putJson("/api/v1/books/{$book->id}", $data);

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
    public function 書籍を削除できる(): void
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
        $response = $this->actingAs($user)->deleteJson("/api/v1/books/{$book->id}");

        // Assert
        $response->assertNoContent();
        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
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
}
