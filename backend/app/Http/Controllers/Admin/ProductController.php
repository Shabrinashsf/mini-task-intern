<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Actions\CreateProduct;
use App\Domain\Catalog\Actions\DeleteProduct;
use App\Domain\Catalog\Actions\UpdateProduct;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = ProductStatus::tryFrom((string) $request->query('status'));
        $category = ($categoryId = $request->integer('category_id')) ? Category::find($categoryId) : null;
        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $products = Product::with('category.parent')
            ->search($request->query('search'))
            ->when($category, fn ($query) => $query->whereIn('category_id', $category->familyIds()))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->sort($request->query('sort'))
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function store(ProductRequest $request, CreateProduct $createProduct): JsonResponse
    {
        $product = $createProduct->handle($request->productData(), $request->file('image'));

        return (new ProductResource($product->load('category.parent')))->response()->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category.parent'));
    }

    public function update(ProductRequest $request, Product $product, UpdateProduct $updateProduct): ProductResource
    {
        $product = $updateProduct->handle(
            $product,
            $request->productData(),
            $request->file('image'),
            $request->boolean('remove_image'),
        );

        return new ProductResource($product->load('category.parent'));
    }

    public function destroy(Product $product, DeleteProduct $deleteProduct): Response
    {
        $deleteProduct->handle($product);

        return response()->noContent();
    }
}
