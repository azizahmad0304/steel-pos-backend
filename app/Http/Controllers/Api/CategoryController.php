<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::query();

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status', 'active'));
        }

        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $allowedSorts = ['name', 'created_at', 'updated_at'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $categories = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string|max:1000',
            'status' => 'sometimes|in:active,inactive',
        ]);

        $existing = Category::where('name', $request->name)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'name' => ['A category with this name already exists.'],
            ]);
        }

        $category = DB::transaction(function () use ($request) {
            return Category::create([
                'name' => $request->name,
                'description' => $request->description,
                'status' => $request->input('status', 'active'),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully.',
            'data' => ['category' => $category],
        ], 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['category' => $category],
        ]);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:categories,name,' . $category->id,
            'description' => 'nullable|string|max:1000',
            'status' => 'sometimes|in:active,inactive',
        ]);

        $existing = Category::where('name', $request->name)->where('id', '!=', $category->id)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'name' => ['A category with this name already exists.'],
            ]);
        }

        DB::transaction(function () use ($category, $request) {
            $category->update($request->only(['name', 'description', 'status']));
        });

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully.',
            'data' => ['category' => $category->fresh()],
        ]);
    }

    public function destroy(Category $category): JsonResponse
    {
        $hasProducts = $category->products()->exists();
        if ($hasProducts) {
            throw ValidationException::withMessages([
                'category' => ['Cannot delete category. It has associated products.'],
            ]);
        }

        DB::transaction(function () use ($category) {
            $category->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully.',
        ]);
    }
}
