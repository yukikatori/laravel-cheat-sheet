<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreRequest;
use App\Http\Requests\Task\UpdateRequest;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tasks = $request->user()
            ->tasks()
            ->with('category:id,name')
            ->select([
                'id',
                'title',
                'description',
                'status',
                'priority',
                'category_id',
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $tasks,
        ]);
    }

    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $task->load('category:id,name');

        return response()->json([
            'data' => $task,
        ]);
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => TaskStatus::InProgress,
            'priority' => $validated['priority'],
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
        ]);

        return response()->json([
            'data' => [
                'id' => $task->id,
            ],
        ], 201);
    }

    public function update(Task $task, UpdateRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $task->update([
            'title' => $validated['title'],
            'priority' => $validated['priority'],
            'description' => $validated['description'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
        ]);

        return response()->json([
            'data' => [
                'id' => $task->id,
            ],
        ], 200);
    }

    public function destroy(Task $task): Response
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->noContent();
    }

    public function complete(Task $task): JsonResponse
    {
        $this->authorize('complete', $task);

        $task->update([
            'status' => TaskStatus::Completed,
        ]);

        return response()->json([
            'data' => [
                'id' => $task->id,
            ],
        ], 200);
    }

    public function uncomplete(Task $task): JsonResponse
    {
        $this->authorize('uncomplete', $task);

        $task->update([
            'status' => TaskStatus::InProgress,
        ]);

        return response()->json([
            'data' => [
                'id' => $task->id,
            ],
        ], 200);
    }
}
