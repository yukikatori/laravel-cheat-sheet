<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * タスク関連ポリシー。
 * CRUDおよび状態遷移は自身のみ可。
 */
class TaskPolicy
{
    public function view(User $auth, Task $task): bool
    {
        return $auth->id === $task->user_id;
    }

    public function create(User $auth): bool
    {
        return true;
    }

    public function update(User $auth, Task $task): bool
    {
        return $auth->id === $task->user_id;
    }

    public function delete(User $auth, Task $task): bool
    {
        return $auth->id === $task->user_id;
    }

    public function complete(User $auth, Task $task): bool
    {
        return $auth->id === $task->user_id;
    }

    public function uncomplete(User $auth, Task $task): bool
    {
        return $auth->id === $task->user_id;
    }
}
