<?php

namespace App\Policies;

use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReadingPlanPolicy
{
    /**
     * 読書計画の編集権限を判定する
     *
     * @param  User  $user  ログインユーザー
     * @param  ReadingPlan  $readingPlan  対象の読書計画
     * @return Response 認可結果
     */
    public function edit(User $user, ReadingPlan $readingPlan): Response
    {
        return $user->id === $readingPlan->user_id
        ? Response::allow()
        : Response::deny('編集の権限がありません');
    }

    /**
     * 読書計画の更新権限を判定する
     *
     * @param  User  $user  ログインユーザー
     * @param  ReadingPlan  $readingPlan  対象の読書計画
     * @return Response 認可結果
     */
    public function update(User $user, ReadingPlan $readingPlan): Response
    {
        return $user->id === $readingPlan->user_id
        ? Response::allow()
        : Response::deny('編集の権限がありません');
    }

    /**
     * 読書計画の削除権限を判定する
     *
     * @param  User  $user  ログインユーザー
     * @param  ReadingPlan  $readingPlan  対象の読書計画
     * @return Response 認可結果
     */
    public function delete(User $user, ReadingPlan $readingPlan): Response
    {
        return $user->id === $readingPlan->user_id
        ? Response::allow()
        : Response::deny('編集の権限がありません');
    }

    /**
     * 読書計画を読了にする権限を判定する
     */
    public function complete(User $user, ReadingPlan $readingPlan): Response
    {
        return $user->id === $readingPlan->user_id
            ? Response::allow()
            : Response::deny('読了にする権限がありません');
    }
}
