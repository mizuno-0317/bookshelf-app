<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.navigation', function ($view) {
            // ログインユーザーの未読通知件数を取得する
            $unreadNotificationCount = Auth::check()
                ? Auth::user()->unreadNotifications()->count()
                : 0;

            // ヘッダーに未読通知件数を渡す
            $view->with('unreadNotificationCount', $unreadNotificationCount);
        });
    }
}
