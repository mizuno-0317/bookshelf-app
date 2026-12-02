<?php

namespace Tests\Unit\Api\v1;

use App\Http\Requests\Api\v1\IndexBookRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexBookTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 検索条件が未入力でもバリデーションは通過する(): void
    {
        // Arrange
        $request = new IndexBookRequest;

        // Act
        $validator = validator(
            [],
            $request->rules()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    /** @test */
    public function 検索条件が存在するジャンルかつ整数の場合はバリデーションは通過する(): void
    {
        // Arrange
        $request = new IndexBookRequest;
        $genre = Genre::create([
            'name' => 'テストジャンル',
        ]);

        $genreId = $genre->id;

        // Act
        $validator = validator(
            ['genre_id' => $genreId],
            $request->rules()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    /** @test */
    public function ジャンルの入力が整数以外の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $request = new IndexBookRequest;

        // Act
        $validator = validator(
            ['genre_id' => 'abc'],
            $request->rules(),
            $request->messages(),
        );

        // Assert
        $this->assertFalse($validator->passes());

        $this->assertSame(
            'ジャンルの値が不正です',
            $validator->errors()->first('genre_id')
        );
    }

    /** @test */
    public function 検索条件が存在しない場合はバリデーションは通過しない(): void
    {
        // Arrange
        $request = new IndexBookRequest;

        // Act
        $validator = validator(
            ['genre_id' => 999999],
            $request->rules(),
            $request->messages(),
        );

        // Assert
        $this->assertFalse($validator->passes());

        $this->assertSame(
            'ジャンルが存在しません',
            $validator->errors()->first('genre_id')
        );
    }

    /** @test */
    public function 検索条件が文字列の場合はバリデーションは通過する(): void
    {
        // Arrange
        $request = new IndexBookRequest;

        // Act
        $validator = validator(
            ['keyword' => 'abc'],
            $request->rules()
        );

        // Assert
        $this->assertTrue($validator->passes());
    }

    /** @test */
    public function 検索条件が256文字以上の場合はバリデーションは通過しない(): void
    {
        // Arrange
        $request = new IndexBookRequest;

        // Act
        $validator = validator(
            ['keyword' => str_repeat('a', 256)],
            $request->rules(),
            $request->messages(),
        );

        // Assert
        $this->assertFalse($validator->passes());

        $this->assertSame(
            'キーワードは255文字以内で入力してください',
            $validator->errors()->first('keyword')
        );
    }
}
