<?php

namespace App\Enums;

enum ReadingPlanStatus: string
{
    case NOT_STARTED = 'not_started';
    case IN_PROGRESS = 'in progress';
    case COMPLETED = 'completed';
    case EXPIRED = 'expired';

    /**
     * ステータスの日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::NOT_STARTED => '未読',
            self::IN_PROGRESS => '読書中',
            self::COMPLETED => '読了',
            self::EXPIRED => '期限切れ',
        };
    }
}
