<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * 読書計画のリマインダー通知を管理するクラス
 */
class ReadingPlanReminderNotification extends Notification
{
    use Queueable;

    /**
     * 通知に必要な情報を受け取る
     *
     * @param  int  $readingPlanId  通知対象の読書計画ID
     * @param  string  $reminderType  通知の種類
     * @param  string  $message  通知に表示するメッセージ
     */
    public function __construct(
        public int $readingPlanId,
        public string $reminderType,
        public string $message,
    ) {}

    /**
     * 通知の送信先を取得する
     *
     * @param  object  $notifiable  通知を受け取るユーザー
     * @return array<int, string> 通知チャンネルの配列
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * データベースに保存する通知データを取得する
     *
     * @param  object  $notifiable  通知を受け取るユーザー
     * @return array<string, mixed> 保存する通知データ
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reading_plan_id' => $this->readingPlanId,
            'timing' => $this->reminderType,
            'title' => '読書計画のお知らせ',
            'body' => $this->message,
        ];
    }
}
