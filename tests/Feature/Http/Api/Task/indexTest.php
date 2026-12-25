<?php

namespace Tests\Feature\Http\Api\Task;

use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_guests_cannot_fetch_tasks(): void
    {
        $this->getJson(route('api.tasks.index'))->assertUnauthorized();
    }

    public function test_user_can_fetch_only_own_tasks_as_json(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $task1 = Task::factory()->create([
            'user_id' => $user1->id,
            'category_id' => null,
        ]);

        $task2 = Task::factory()->create([
            'user_id' => $user2->id,
            'category_id' => null,
        ]);

        $response = $this->actingAs($user1)->getJson(route('api.tasks.index'));

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $task1->id);

        $response->assertJsonMissing([
            'id' => $task2->id,
        ]);
    }

    public function test_fetched_tasks_lists_in_updated_at_descending_order(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id]);

        $newTask = Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'updated_at' => now(),
        ]);

        $oldTask = Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'updated_at' => now()->subday(),
        ]);

        $response = $this->actingAs($user)->getJson(route('api.tasks.index'));

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $newTask->id);
        $response->assertJsonPath('data.1.id', $oldTask->id);
    }

    public function test_fetched_tasks_lists_in_id_descending_order_when_updated_at_is_equal(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id]);
        $updatedAt = now()->subDay();

        $task1 = Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'updated_at' => $updatedAt,
        ]);

        $task2 = Task::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'updated_at' => $updatedAt,
        ]);

        $response = $this->actingAs($user)->getJson(route('api.tasks.index'));

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $task2->id);
        $response->assertJsonPath('data.1.id', $task1->id);
    }

    public function test_returns_empty_data_when_user_has_no_tasks(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(route('api.tasks.index'));

        $response->assertOk();
            $response->assertExactJson([
                'data' => [],
        ]);
    }

    public function test_returns_expected_task_fields_and_values(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create([
            'name' => 'test category',
            'user_id' => $user->id,
        ]);

        $task = Task::factory()->create([
            'title' => 'テストタイトル',
            'description' => '内容のテスト',
            'status' => TaskStatus::InProgress,
            'priority' => 1,
            'user_id' => $user->id,
            'category_id' => $category->id,
            'created_at' => '2026-10-26',
        ]);

        $response = $this->actingAs($user)->getJson(route('api.tasks.index'));

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $task->id);
        $response->assertJsonPath('data.0.title', 'テストタイトル');
        $response->assertJsonPath('data.0.description', '内容のテスト');
        $response->assertJsonPath('data.0.status', 'in_progress');
        $response->assertJsonPath('data.0.priority', 1);
        $response->assertJsonPath('data.0.category_id', $category->id);
    }
}
