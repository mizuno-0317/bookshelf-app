<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\ReadingPlanReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ログインユーザーは通知一覧を取得できる
     */
    public function test_ログインユーザーは通知一覧を取得できる(): void
    {
        // Arrange
        $this->seed();
        $user = User::factory()->create();

        // テスト用の通知を作成する
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ReadingPlanReminderNotification',
            'data' => [
                'reading_plan_id' => 1,
                'reminder_type' => 'target_day',
                'message' => '読書計画の目標日です。',
            ],
            'read_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user)->get(route('notifications.index'));

        // Assert
        $response->assertOk();
        $response->assertViewHas('notifications', function ($notifications) {
            return $notifications->count() === 1;
        });
    }

    /**
     * 未ログインユーザーは通知一覧を取得できない
     */
    public function test_未ログインユーザーは通知一覧を取得できない(): void
    {
        // Act
        $response = $this->get(route('notifications.index'));

        // Assert
        $response->assertRedirect(route('login'));
    }

    /**
     * ログインユーザーは通知を既読にできる
     */
    public function test_ログインユーザーは通知を既読にできる(): void
    {
        // Arrange
        $user = User::factory()->create();

        // テスト用の通知を作成する
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ReadingPlanReminderNotification',
            'data' => [
                'reading_plan_id' => 1,
                'reminder_type' => 'target_day',
                'message' => '読書計画の目標日です。',
            ],
            'read_at' => null,
        ]);

        // Act
        $response = $this->actingAs($user)->post(route('notifications.read', $notification->id));

        // Assert
        $response->assertRedirect(route('notifications.index'));
        $this->assertNotNull(
            $notification->fresh()->read_at
        );
    }

    /**
     * ログインユーザーは他人の通知を既読にはできない
     */
    public function test_ログインユーザーは他人の通知を既読にできない(): void
    {
        // Arrange
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        // Bさんの通知を作成する
        $notification = $userB->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ReadingPlanReminderNotification',
            'data' => [
                'reading_plan_id' => 1,
                'reminder_type' => 'target_day',
                'message' => '読書計画の目標日です。',
            ],
            'read_at' => null,
        ]);

        // Act
        $response = $this->actingAs($userA)
            ->post(route('notifications.read', $notification->id));

        // Assert
        $response->assertNotFound();
        $this->assertNull(
            $notification->fresh()->read_at
        );

    }

    /**
     * 目標日の3日前にリマインダー通知が送信される
     */
    public function test_目標日の3日前にリマインダー通知が送信される(): void
    {
        // Arrange
        Notification::fake();

        $user = User::factory()->create();
        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'in progress',
            'target_date' => now()->addDays(3),
        ]);

        // Act
        $this->artisan('reading-plans:send-reminders');

        // Assert
        Notification::assertSentTo(
            $user,
            ReadingPlanReminderNotification::class
        );
    }

    /**
     * 目標日の3日後にリマインダー通知が送信される
     */
    public function test_目標日の3日後にリマインダー通知が送信される(): void
    {
        // Arrange
        Notification::fake();

        $user = User::factory()->create();
        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'in progress',
            'target_date' => now()->subDays(3),
        ]);

        // Act
        $this->artisan('reading-plans:send-reminders');

        // Assert
        Notification::assertSentTo(
            $user,
            ReadingPlanReminderNotification::class
        );
    }

    /**
     * 目標日の当日にリマインダー通知が送信される
     */
    public function test_目標日の当日にリマインダー通知が送信される(): void
    {
        // Arrange
        Notification::fake();

        $user = User::factory()->create();
        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877711',
            'description' => 'テストの説明',
        ]);

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'in progress',
            'target_date' => now(),
        ]);

        // Act
        $this->artisan('reading-plans:send-reminders');

        // Assert
        Notification::assertSentTo(
            $user,
            ReadingPlanReminderNotification::class
        );
    }

    /**
     * 通知対象外の日付ではリマインダー通知が送信されない
     */
    public function test_通知対象外の日付ではリマインダー通知が送信されない(): void
    {
        // Arrange
        Notification::fake();

        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877712',
            'description' => 'テストの説明',
        ]);

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'in progress',
            'target_date' => now()->addDays(5),
        ]);

        // Act
        $this->artisan('reading-plans:send-reminders');

        // Assert
        Notification::assertNothingSent();
    }

    /**
     * 同じ種類のリマインダー通知は重複送信されない
     */
    public function test_同じ種類のリマインダー通知は重複送信されない(): void
    {
        // Arrange
        $user = User::factory()->create();

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'published_date' => '2026-11-11',
            'isbn' => '9999888877713',
            'description' => 'テストの説明',
        ]);

        $readingPlan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'in progress',
            'target_date' => now()->addDays(3),
        ]);

        // すでに送信済みの通知を作成する
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => ReadingPlanReminderNotification::class,
            'data' => [
                'reading_plan_id' => $readingPlan->id,
                'timing' => 'three_days_before',
                'title' => '読書計画のお知らせ',
                'body' => '目標日まであと3日です',
            ],
            'read_at' => null,
        ]);

        Notification::fake();

        // Act
        $this->artisan('reading-plans:send-reminders');

        // Assert
        Notification::assertNothingSent();
    }
}
