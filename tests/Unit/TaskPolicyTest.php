<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use PHPUnit\Framework\TestCase;

class TaskPolicyTest extends TestCase
{
    public function test_update_requires_ownership(): void
    {
        $policy = new TaskPolicy;

        $owner = new User(['id' => 1, 'role' => 'user']);
        $other = new User(['id' => 2, 'role' => 'user']);
        $admin = new User(['id' => 3, 'role' => 'admin']);
        $task = new Task(['user_id' => 1]);

        $this->assertTrue($policy->update($owner, $task));
        $this->assertFalse($policy->update($other, $task));
        $this->assertFalse($policy->update($admin, $task)); // 管理者も不可
    }

    public function test_delete_allows_admin(): void
    {
        $policy = new TaskPolicy;
        $admin = new User(['id' => 3, 'role' => 'admin']);
        $task = new Task(['user_id' => 1]);

        $this->assertTrue($policy->delete($admin, $task));
    }
}
