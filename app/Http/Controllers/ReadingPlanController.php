<?php

namespace App\Http\Controllers;

use App\Enums\ReadingPlanStatus;
use App\Http\Requests\StoreReadingPlanRequest;
use App\Http\Requests\UpdateReadingPlanRequest;
use App\Models\Book;
use App\Models\ReadingPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReadingPlanController extends Controller
{
    /**
     * 読書計画ページ画面を表示する
     *
     * @param  Request  $request  絞り込み条件
     */
    public function index(Request $request): View
    {
        // URLからステータスを取得する
        $currentStatus = $request->query('status');

        // 読書計画を取得する
        $readingPlans = ReadingPlan::with('book')
            ->where('user_id', auth()->id())
            ->when($currentStatus, function ($query) use ($currentStatus) {
                $query->where('status', $currentStatus);
            })
            ->get();

        return view('reading-plans.index', compact(
            'readingPlans',
            'currentStatus'
        ));

    }

    /**
     * 読書計画の新規作成画面を表示する
     */
    public function create(): View
    {
        // 書籍を取得する
        $books = Book::all();

        return view('reading-plans.create', compact('books'));
    }

    /**
     * 読書計画の新規作成処理
     *
     * @param  StoreReadingPlanRequest  $request  作成する計画内容
     */
    public function store(StoreReadingPlanRequest $request): RedirectResponse
    {
        // バリデーション済みの読書計画を取得する
        $validated = $request->validated();

        // 読書計画を作成する
        ReadingPlan::create([
            'user_id' => auth()->id(),
            'book_id' => $validated['book_id'],
            'target_date' => $validated['target_date'],
            'status' => ReadingPlanStatus::InProgress,
        ]);

        return redirect()
            ->route('reading-plans.index')
            ->with('success', '読書計画を登録しました');
    }

    /**
     * 読書計画の編集画面を表示する
     *
     * @param  ReadingPlan  $readingPlan  更新対象の読書計画
     */
    public function edit(ReadingPlan $readingPlan): View
    {
        $this->authorize('edit', $readingPlan);

        // 紐づいている書籍情報を取得する
        $readingPlan->load('book');

        // 書籍情報を取得する
        $books = Book::all();

        return view('reading-plans.edit', compact('books', 'readingPlan'));
    }

    /**
     * 読書計画を更新する
     *
     * @param  UpdateReadingPlanRequest  $request  読書計画の更新内容
     * @param  ReadingPlan  $readingPlan  更新対象の読書計画
     */
    public function update(UpdateReadingPlanRequest $request, ReadingPlan $readingPlan): RedirectResponse
    {
        $this->authorize('update', $readingPlan);

        // バリデーション済みの更新内容を取得する
        $validated = $request->validated();

        // 読了の場合は完了日を設定、それ以外は空にする
        $validated['completed_at'] = $readingPlan->status === ReadingPlanStatus::Completed
            ? $readingPlan->completed_at
            : null;

        // 読書計画を更新する
        $readingPlan->update($validated);

        return redirect()
            ->route('reading-plans.index')
            ->with('success', '更新が完了しました');
    }

    /**
     * 読書計画を削除する
     *
     * @param  ReadingPlan  $readingPlan  削除対象の読書計画
     */
    public function destroy(ReadingPlan $readingPlan): RedirectResponse
    {
        $this->authorize('delete', $readingPlan);

        // 書籍情報を削除する
        $readingPlan->delete();

        return redirect(route('reading-plans.index'));
    }

    /**
     * 読書計画を読了にする
     */
    public function complete(ReadingPlan $readingPlan): RedirectResponse
    {
        $this->authorize('complete', $readingPlan);

        $readingPlan->update([
            'status' => ReadingPlanStatus::Completed,
            'completed_at' => now()->toDateString(),
        ]);

        return redirect()
            ->route('reading-plans.index')
            ->with('success', '読書計画を読了にしました。');
    }
}
