<?php

namespace Tests\Unit;

use App\Http\Resources\Api\v1\BookResource;
use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class BookResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍情報を正しい形式で取得できる
     */
    public function test_書籍情報を正しい形式で取得できる(): void
    {
        // Arrange
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'Laravel入門',
            'author' => '山田花子',
            'published_date' => '2026-11-11',
            'image_url' => 'https://example.com/book.jpg',
            'isbn' => '9999888877711',
            'description' => 'Laravelの入門書',
        ]);

        $genre = Genre::create([
            'name' => 'プログラミング',
        ]);

        $book->genres()->attach($genre->id);

        // Act
        $resource = new BookResource(
            $book->load('genres')->loadCount('reviews')
                ->loadAvg('reviews', 'rating')
        );

        $result = $resource->toArray(new Request);

        // Assert
        $this->assertSame($book->id, $result['id']);
        $this->assertSame('Laravel入門', $result['title']);
        $this->assertSame('山田花子', $result['author']);
        $this->assertSame(
            '2026-11-11T00:00:00+00:00',
            $result['published_date']
        );
        $this->assertSame(
            'https://example.com/book.jpg',
            $result['image_url']
        );
        $this->assertSame('9999888877711', $result['isbn']);
        $this->assertSame('Laravelの入門書', $result['description']);
        $this->assertEquals([
            [
                'id' => $genre->id,
                'name' => 'プログラミング',
            ],
        ], $result['genres']->toArray());

        $this->assertSame(0, $result['review_count']);
        $this->assertNull($result['average_rating']);
    }
}
