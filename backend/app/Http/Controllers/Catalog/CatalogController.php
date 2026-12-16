<?php

namespace App\Http\Controllers\Catalog;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    private const RELATED_LIMIT = 4;

    public function categories(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount(['products' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $categorySlug = $request->query('category');

        $products = Product::published()
            ->with('category')
            ->search($request->query('search'))
            ->when(is_string($categorySlug) && $categorySlug !== '', fn ($query) => $query->whereRelation('category', 'slug', $categorySlug))
            ->sort($request->query('sort'))
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(string $slug): ProductResource
    {
        return new ProductResource($this->findPublished($slug));
    }

    public function related(string $slug): AnonymousResourceCollection
    {
        $product = $this->findPublished($slug);

        $related = Product::published()
            ->with('category')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->sort('latest')
            ->limit(self::RELATED_LIMIT)
            ->get();

        return ProductResource::collection($related);
    }

    private function findPublished(string $slug): Product
    {
        return Product::published()->with('category')->where('slug', $slug)->firstOrFail();
    }
}
