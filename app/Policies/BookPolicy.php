<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BookPolicy
{
    /**
     * 書籍詳細の編集権限を判定する
     *
     * @param  User  $user  ログインユーザー
     * @param  Book  $book  対象の書籍
     * @return Response 認可結果
     */
    public function edit(User $user, Book $book): Response
    {
        return $user->id === $book->user_id
        ? Response::allow()
        : Response::deny('編集の権限がありません');
    }

    /**
     * 書籍の更新権限を判定する
     *
     * @param  User  $user  ログインユーザー
     * @param  Book  $book  対象の書籍
     * @return Response 認可結果
     */
    public function update(User $user, Book $book): Response
    {
        return $user->id === $book->user_id
        ? Response::allow()
        : Response::deny('編集の権限がありません');
    }

    /**
     * 書籍の削除権限を判定する
     *
     * @param  User  $user  ログインユーザー
     * @param  Book  $book  対象の書籍
     * @return Response 認可結果
     */
    public function delete(User $user, Book $book): Response
    {
        return $user->id === $book->user_id
        ? Response::allow()
        : Response::deny('削除の権限がありません');
    }
}
