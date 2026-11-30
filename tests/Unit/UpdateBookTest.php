<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateBookTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 正しい入力内容でバリデーションは通過する(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    /** @test */
    public function タイトルが未入力の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => '',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function タイトルが256文字以上場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => str_repeat('あ', 256),
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 著者が未入力の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);

        $request = [
            'title' => 'テスト書籍',
            'author' => '',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 著者が256文字以上の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => str_repeat('あ', 256),
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 出版日未入力の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 出版日が不正な入力の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => 'テスト出版日',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function isb_nが未入力の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function isb_nが13桁の数字でない場合は通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '99998888777',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 他の書籍と_isb_nが重複する場合はバリデーションは通過しない(): void
    {
        // Arrange

        $this->seed([
            UserSeeder::class,
        ]);

        $genre = Genre::create([
            'name' => '小説',
        ]);
        $user = User::first();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ]);

        $request = [
            'title' => '重複用書籍',
            'author' => '重複用著者',
            'published_date' => '2026-10-10',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test2.jpg',
            'genres' => [$genre->id],
            'description' => '重複用の説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 自分自身の_isb_nが重複する場合はバリデーションは通過する(): void
    {
        // Arrange

        $this->seed([
            UserSeeder::class,
        ]);

        $genre = Genre::create([
            'name' => '小説',
        ]);
        $user = User::first();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ]);

        $request = [
            'title' => '重複用書籍',
            'author' => '重複用著者',
            'published_date' => '2026-10-10',
            'isbn' => $book->isbn,
            'image_url' => 'https://example.com/test2.jpg',
            'genres' => [$genre->id],
            'description' => '重複用の説明',
        ];

        // Act
        $requestInstance = new UpdateBookRequest;

        $requestInstance->setRouteResolver(function () use ($book) {
            $route = new Route(
                'PUT',
                '/books/{book}',
                ['uses' => function () {}]
            );

            $route->bind(request()->create('/books/'.$book->id, 'PUT'));

            return $route;
        });

        $validator = Validator::make(
            $request,
            $requestInstance->rules()
        );

        // Assert

        $this->assertTrue($validator->passes());
    }

    /** @test */
    public function ジャンルが未入力の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function 登録のないジャンルではバリデーションは通過しない(): void
    {
        // Arrange

        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'https://example.com/test.jpg',
            'genres' => [1],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }

    /** @test */
    public function イメージが_ur_l形式以外の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $genre = Genre::create([
            'name' => '小説',
        ]);
        $request = [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'image_url' => 'test@example.com',
            'genres' => [$genre->id],
            'description' => 'テストの説明',
        ];

        // Act
        $validator = Validator::make(
            $request, (new UpdateBookRequest)->rules()
        );

        // Assert
        $this->assertFalse($validator->passes());
    }
}
