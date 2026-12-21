<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * 通知機能を管理するController
 */
class NotificationController extends Controller
{
    /**
     * ログインユーザーの通知一覧を表示する
     */
    public function index(): View
    {
        // ログインユーザーの通知を新しい順に取得する
        $notifications = auth()->user()
            ->notifications()
            ->latest()
            ->get();

        return view('notifications.index', compact('notifications'));
    }

    /**
     * 通知を既読にする
     *
     * @param  string  $id  通知ID
     */
    public function read(string $id): RedirectResponse
    {
        // ログインユーザーからの通知から対象を取得する
        $notification = auth()->user()
            ->notifications()
            ->findOrFail($id);

        // 通知を既読にする
        $notification->markAsRead();

        return redirect()
            ->route('notifications.index')
            ->with('success', '通知を既読にしました');
    }
}
