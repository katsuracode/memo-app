<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * 一覧閲覧（認証済みなら誰でもOK。表示範囲は index 側で制御）
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * 詳細閲覧: 本人 or 管理者
     */
    public function view(User $user, Task $task): bool
    {
        return $user->id === $task->user_id || $user->isAdmin();
    }

    /**
     * 新規作成: 認証済みなら誰でもOK
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * 編集/更新: 本人のみ（管理者も不可）
     */
    public function update(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    /**
     * 削除: 本人 or 管理者
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id || $user->isAdmin();
    }

    /**
     * 完了にする: 本人のみ
     */
    public function complete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    /**
     * 画像削除: 本人のみ（管理者も不可）
     */
    public function deleteImage(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }
}
