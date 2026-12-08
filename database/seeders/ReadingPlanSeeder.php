<?php

namespace Database\Seeders;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReadingPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $yamada = User::findOrFail(1);
        $suzuki = User::findOrFail(2);

        $books = Book::orderBy('id')->take(6)->get();
        if ($books->count() < 6) {
            throw new \RuntimeException('読書計画に必要な書籍が６冊ありません。');
        }

        $today = Carbon::today();

        $plans = [
            [
                'user' => $yamada,
                'book' => $books[0],
                'target_date' => $today->copy()->addDays(3),
                'status' => ReadingPlanStatus::IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'user' => $yamada,
                'book' => $books[1],
                'target_date' => $today->copy(),
                'status' => ReadingPlanStatus::IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'user' => $yamada,
                'book' => $books[2],
                'target_date' => $today->copy()->subDays(3),
                'status' => ReadingPlanStatus::IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'user' => $yamada,
                'book' => $books[3],
                'target_date' => $today->copy()->addDays(7),
                'status' => ReadingPlanStatus::IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'user' => $yamada,
                'book' => $books[4],
                'target_date' => $today->copy()->subDays(10),
                'status' => ReadingPlanStatus::COMPLETED,
                'completed_at' => $today->copy()->subDays(5),
            ],
            [
                'user' => $suzuki,
                'book' => $books[5],
                'target_date' => $today->copy()->addDays(5),
                'status' => ReadingPlanStatus::IN_PROGRESS,
                'completed_at' => null,
            ],
        ];

        foreach ($plans as $plan) {
            ReadingPlan::factory()
                ->for($plan['user'])
                ->for($plan['book'])
                ->create([
                    'target_date' => $plan['target_date'],
                    'status' => $plan['status'],
                    'completed_at' => $plan['completed_at'],
                ]);
        }
    }
}
