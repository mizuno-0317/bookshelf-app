<?php

namespace App\Enums;

enum ReadingPlanStatus: string
{
    case InProgress = 'in progress';
    case Completed = 'completed';

    /**
     * ステータスの日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::InProgress => '読書中',
            self::Completed => '読了',
        };
    }

    /**
     * ステータスごとのバッジの色を取得
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::InProgress => 'bg-blue-100 text-blue-800',
            self::Completed => 'bg-green-100 text-green-800',
        };
    }
}
