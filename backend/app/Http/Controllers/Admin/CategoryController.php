<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Actions\DeleteCategory;
use App\Domain\Catalog\Models\Category;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $all = Category::withCount(['products', 'children'])
            ->with('parent:id,name,slug')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $ordered = collect();

        foreach ($all->whereNull('parent_id') as $root) {
            $ordered->push($root);
            $ordered = $ordered->concat($all->where('parent_id', $root->id));
        }

        return CategoryResource::collection($ordered);
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated())->loadCount(['products', 'children'])->load('parent:id,name,slug');

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount(['products', 'children'])->load('parent:id,name,slug'));
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category->loadCount(['products', 'children'])->load('parent:id,name,slug'));
    }

    public function destroy(Category $category, DeleteCategory $deleteCategory): Response
    {
        $deleteCategory->handle($category);

        return response()->noContent();
    }
}
