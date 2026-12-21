<?php

namespace App\Console\Commands;

use App\Models\ReadingPlan;
use App\Notifications\ReadingPlanReminderNotification;
use Illuminate\Console\Command;

/**
 * 読書計画のリマインダー通知を送信するCommand
 */
class SendReadingPlanReminders extends Command
{
    /**
     * コマンドの実行名
     *
     * @var string
     */
    protected $signature = 'reading-plans:send-reminders';

    /**
     * コマンドの説明
     *
     * @var string
     */
    protected $description = '読書計画のリマインダー通知を送信する';

    /**
     * 読書計画を確認して通知を送信する
     *
     * @return int コマンドの実行結果
     */
    public function handle(): int
    {
        $readingPlans = ReadingPlan::where('status', 'in progress')->get();

        $today = now()->startOfDay();
        $sentCount = 0;

        foreach ($readingPlans as $readingPlan) {
            $targetDate = $readingPlan->target_date->startOfDay();

            $daysUntilTarget = (int) $today->diffInDays($targetDate, false);

            $reminderType = null;
            $message = null;

            if ($daysUntilTarget === 3) {
                $reminderType = 'three_days_before';
                $message = '目標日まであと3日です';
            } elseif ($daysUntilTarget === 0) {
                $reminderType = 'on_due_date';
                $message = '本日が読書目標日です';
            } elseif ($daysUntilTarget === -3) {
                $reminderType = 'three_days_after';
                $message = '目標日から3日経過しました';
            }

            if ($reminderType === null || $message === null) {
                continue;
            }

            $alreadySent = $readingPlan->user->notifications()
                ->where('type', ReadingPlanReminderNotification::class)
                ->where('data->reading_plan_id', $readingPlan->id)
                ->where('data->timing', $reminderType)
                ->exists();
            if ($alreadySent) {
                continue;
            }

            $readingPlan->user->notify(
                new ReadingPlanReminderNotification(
                    $readingPlan->id,
                    $reminderType,
                    $message,
                )
            );

            $sentCount++;

        }
        $this->info("リマインダー通知を{$sentCount}件送信しました。");

        return Command::SUCCESS;
    }
}
