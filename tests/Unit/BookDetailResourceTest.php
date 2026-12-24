<?php

namespace Tests\Unit;

use App\Http\Resources\Api\v1\BookDetailResource;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class BookDetailResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍詳細情報を正しい形式で取得できる(): void
    {
        // Arrange
        $this->seed();

        $user = User::first();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田太郎',
            'published_date' => '2026-11-11',
            'image_url' => 'https://example.com/book.jpg',
            'isbn' => '9999888877728',
            'description' => 'Laravelの入門書',
        ]);

        $genre = Genre::create([
            'name' => 'プログラミング',
        ]);

        $book->genres()->attach($genre->id);

        $reviewUser = User::create([
            'name' => 'テストユーザー',
            'email' => 'review@example.com',
            'password' => 'password',
        ]);

        Review::create([
            'user_id' => $reviewUser->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても分かりやすい本です。',
        ]);

        // Act
        $book->load(['genres', 'reviews.user']);

        $result = (new BookDetailResource($book))
            ->toArray(new Request);

        // Assert
        $this->assertSame($book->id, $result['id']);
        $this->assertSame('Laravel入門', $result['title']);
        $this->assertSame('山田太郎', $result['author']);
        $this->assertSame('2026-11-11T00:00:00+00:00', $result['published_date']);
        $this->assertSame('https://example.com/book.jpg', $result['image_url']);
        $this->assertSame('9999888877728', $result['isbn']);
        $this->assertSame('Laravelの入門書', $result['description']);

        $this->assertEquals([
            [
                'id' => $genre->id,
                'name' => 'プログラミング',
            ],
        ], $result['genres']->toArray());

        $this->assertEquals([
            [
                'user_name' => 'テストユーザー',
                'rating' => 5,
                'comment' => 'とても分かりやすい本です。',
                'created_at' => $result['reviews'][0]['created_at'],
            ],
        ], $result['reviews']->toArray());
    }
}
