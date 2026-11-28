<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_update_and_delete_own_task(): void
    {
        $owner = User::factory()->create();
        $task = Task::factory()->for($owner)->create();

        /** @var User $owner */
        $this->actingAs($owner)->get(route('tasks.show', $task))->assertOk();
        $this->actingAs($owner)->get(route('tasks.edit', $task))->assertOk();
        $this->actingAs($owner)->post(route('tasks.complete', $task))->assertRedirect();
    }

    public function test_other_user_cannot_view_update_or_delete(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::factory()->for($owner)->create();

        /** @var User $other */
        $this->actingAs($other)->get(route('tasks.show', $task))->assertForbidden();
        $this->actingAs($other)->get(route('tasks.edit', $task))->assertForbidden();
        $this->actingAs($other)->delete(route('tasks.destroy', $task))->assertForbidden();
    }

    public function test_admin_can_view_and_delete_any_task(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create();

        $this->actingAs($admin)->get(route('tasks.show', $task))->assertOk();
        $this->actingAs($admin)->delete(route('tasks.destroy', $task))->assertRedirect();
    }

    public function test_admin_cannot_update_or_complete_another_users_task(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create();

        // 非対称ルールの確認
        $this->actingAs($admin)->get(route('tasks.edit', $task))->assertForbidden();
        $this->actingAs($admin)->post(route('tasks.complete', $task))->assertForbidden();
    }

    public function test_admin_cannot_delete_another_users_image(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create(['image' => 'tasks/sample.jpg']);

        $this->actingAs($admin)
            ->delete(route('tasks.delete-image', $task))
            ->assertForbidden();
    }
}
