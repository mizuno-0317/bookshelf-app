<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    /**
     *  ログインユーザーは読書計画画面を表示できる
     */
    public function test_ログインユーザーは読書計画画面を表示できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::first();

        // Act
        $response = $this->actingAs($user)->get(route('reading-plans.index'));

        // Assert
        $response->assertOK();

    }

    /**
     *  未ログインユーザーは読書計画画面を表示できない
     */
    public function test_未ログインユーザーは読書計画画面を表示できない(): void
    {
        // Act
        $response = $this->get(route('reading-plans.index'));

        // Assert
        $response->assertRedirect(route('login'));

    }

    /**
     *  ログインユーザーは自身の読書計画を取得できる
     */
    public function test_ログインユーザーは自身の読書計画を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $book = Book::first();

        $readingPlan1 = ReadingPlan::create([
            'user_id' => $user1->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $readingPlan2 = ReadingPlan::create([
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-30',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user1)->get(route('reading-plans.index'));

        // Assert
        $response->assertViewHas('readingPlans', function ($readingPlans) use ($readingPlan1, $readingPlan2) {
            return $readingPlans->contains('id', $readingPlan1->id)
                && ! $readingPlans->contains('id', $readingPlan2->id);
        });

    }

    /**
     *  ログインユーザーは読書計画を作成できる
     */
    public function test_ログインユーザーは読書計画を作成できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $data = [
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
        ];

        // Act
        $response = $this->actingAs($user)->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.index'));
        $response->assertSessionHas('success', '読書計画を登録しました');

        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25 00:00:00',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

    }

    /**
     *  目標日の入力がない場合は読書計画を作成できない
     */
    public function test_目標日の入力がない場合はバリデーションエラーになる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $data = [
            'book_id' => $book->id,
            'target_date' => '',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.create'));
        $response->assertSessionHasErrors([
            'target_date' => '目標日の設定は必須です',
        ]);

        $this->assertDatabaseMissing('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

    }

    /**
     *  目標日の入力が日付形式でない場合は読書計画は作成できない
     */
    public function test_目標日が日付形式でない場合はバリデーションエラーになる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $data = [
            'book_id' => $book->id,
            'target_date' => 'abc',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.create'));
        $response->assertSessionHasErrors([
            'target_date' => '日付形式で入力してください',
        ]);

        $this->assertDatabaseMissing('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

    }

    /**
     * 書籍情報の入力がない場合は読書計画が作成できない
     */
    public function test_書籍情報の入力がない場合はバリデーションエラーになる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $data = [
            'book_id' => '',
            'target_date' => '2026-12-25',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.create'));
        $response->assertSessionHasErrors([
            'book_id' => '書籍を選択してください',
        ]);

        $this->assertDatabaseMissing('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

    }

    /**
     * 登録のない書籍情報では読書計画は登録できない
     */
    public function test_登録のない書籍情報の場合はバリデーションエラーになる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $data = [
            'book_id' => 99999,
            'target_date' => '2026-12-25',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.create'));
        $response->assertSessionHasErrors([
            'book_id' => '登録されていない書籍です',
        ]);

        $this->assertDatabaseMissing('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    /**
     * ユーザーは読書中の書籍を重複して読書計画に登録できない
     */
    public function test_読書中の書籍を重複して読書計画に登録できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-23',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $data = [
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
        ];

        // Act
        $beforeCount = ReadingPlan::count();
        $response = $this->actingAs($user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.create'));
        $response->assertSessionHasErrors([
            'book_id' => '読書中の書籍は重複して登録できません',
        ]);

        $this->assertDatabaseCount('reading_plans', $beforeCount);
    }

    /**
     * ユーザーは読了した書籍であれば同じ書籍を読書計画に登録できる
     */
    public function test_ユーザーは読了した書籍であれば同じ書籍を読書計画に登録できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-23',
            'status' => ReadingPlanStatus::Completed,
            'completed_at' => '2026-12-22',
        ]);

        $data = [
            'book_id' => $book->id,
            'target_date' => '2027-1-30',
        ];

        // Act
        $beforeCount = ReadingPlan::count();
        $response = $this->actingAs($user)
            ->from(route('reading-plans.create'))
            ->post(route('reading-plans.store'), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseCount('reading_plans', $beforeCount + 1);

        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2027-01-30 00:00:00',
            'status' => ReadingPlanStatus::InProgress->value,
            'completed_at' => null,
        ]);
    }

    /**
     *  ログインユーザーは自身の読書計画編集画面を取得できる
     */
    public function test_ログインユーザーは自身の読書計画編集画面を取得できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user)->get(route('reading-plans.edit', $readingPlan));

        // Assert
        $response->assertOk();
        $response->assertViewHas('readingPlan', function ($viewReadingPlan) use ($readingPlan) {
            return $viewReadingPlan->id === $readingPlan->id;
        });

    }

    /**
     *  ログインユーザーは他人の読書計画編集画面を取得できない
     */
    public function test_ログインユーザーは他人の読書計画編集画面を取得できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $book = Book::first();

        $readingPlan1 = ReadingPlan::create([
            'user_id' => $user1->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $readingPlan2 = ReadingPlan::create([
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-30',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user1)->get(route('reading-plans.edit', $readingPlan2));

        // Assert
        $response->assertForbidden();

    }

    /**
     *  ログインユーザーは自身の読書計画を編集できる
     */
    public function test_ログインユーザーは自身の読書計画を編集できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $data = [
            'target_date' => '2026-12-30',
        ];

        // Act
        $response = $this->actingAs($user)->put(route('reading-plans.update', $readingPlan), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-30 00:00:00',
        ]);

    }

    /**
     *  ログインユーザーは他人の読書計画を編集できない
     */
    public function test_ログインユーザーは他人の読書計画を編集できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $data = [
            'target_date' => '2026-12-30',
        ];

        // Act
        $response = $this->actingAs($user1)->put(route('reading-plans.update', $readingPlan), $data);

        // Assert
        $response->assertForbidden();

    }

    /**
     *  日付の入力がない場合は読書計画を更新できない
     */
    public function test_日付の入力がない場合は読書計画を更新できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $data = [
            'target_date' => '',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('reading-plans.edit', $readingPlan))
            ->put(route('reading-plans.update', $readingPlan), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.edit', $readingPlan));
        $response->assertSessionHasErrors([
            'target_date' => '目標日の設定は必須です',
        ]);
        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25 00:00:00',
        ]);

    }

    /**
     *  日付の入力が日付形式でない場合は読書計画を更新できない
     */
    public function test_日付の入力が日付形式でない場合は読書計画を更新できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        $data = [
            'target_date' => 'abc',
        ];

        // Act
        $response = $this->actingAs($user)
            ->from(route('reading-plans.edit', $readingPlan))
            ->put(route('reading-plans.update', $readingPlan), $data);

        // Assert
        $response->assertRedirect(route('reading-plans.edit', $readingPlan));
        $response->assertSessionHasErrors([
            'target_date' => '日付形式で入力してください',
        ]);
        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25 00:00:00',
        ]);

    }

    /**
     *  ログインユーザーは自身の読書計画を削除できる
     */
    public function test_ログインユーザーは自身の読書計画を削除できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user)->delete(route('reading-plans.destroy', $readingPlan));

        // Assert
        $response->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseMissing('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25 00:00:00',
        ]);

    }

    /**
     *  ログインユーザーは他人の読書計画を削除できない
     */
    public function test_ログインユーザーは他人の読書計画を削除できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user1)->delete(route('reading-plans.destroy', $readingPlan));

        // Assert
        $response->assertForbidden();
        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25 00:00:00',
        ]);

    }

    /**
     *  ログインユーザーは自身の読書計画を読了にすることができる
     */
    public function test_ログインユーザーは自身の読書計画を読了に変更できる(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user)->post(route('reading-plans.complete', $readingPlan));

        // Assert
        $response->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => ReadingPlanStatus::Completed->value,
        ]);

        $this->assertNotNull($readingPlan->fresh()->completed_at);

    }

    /**
     *  ログインユーザーは他人の読書計画を読了にすることができない
     */
    public function test_ログインユーザーは他人の読書計画を読了に変更できない(): void
    {
        // Arrange
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
        ]);

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $book = Book::first();

        $readingPlan = ReadingPlan::create([
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'target_date' => '2026-12-25',
            'status' => ReadingPlanStatus::InProgress,
            'completed_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user1)->post(route('reading-plans.complete', $readingPlan));

        // Assert
        $response->assertForbidden();
        $this->assertDatabaseHas('reading_plans',[
            'user_id' => $user2->id,
            'book_id' => $book->id,
            'status' => ReadingPlanStatus::InProgress->value,
            'completed_at' => null,
        ]);

    }
}
