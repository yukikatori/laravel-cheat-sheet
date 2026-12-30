<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreRequest;
use App\Http\Requests\Category\UpdateRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = $request
            ->user()
            ->categories()
            ->select(['id', 'name'])
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'data' => $categories,
        ]);
    }

    public function show(Category $category): JsonResponse
    {
        $this->authorize('view', $category);

        return response()->json([
            'data' => [
                'id' => $category->id,
                'name' => $category->name,
            ],
        ]);
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $category = Category::create([
            'name' => $validated['name'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'data' => [
                'id' => $category->id,
            ],
        ], 201);
    }

    public function update(Category $category, UpdateRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $category->update([
            'name' => $validated['name'],
        ]);

        return response()->json([
            'data' => [
                'id' => $category->id,
            ],
        ], 200);
    }

    public function destroy(Category $category): Response
    {
        $this->authorize('delete', $category);

        $category->delete();

        return response()->noContent();
    }
}
