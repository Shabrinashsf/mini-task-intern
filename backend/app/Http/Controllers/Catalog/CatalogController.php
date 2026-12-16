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
        $published = fn ($query) => $query->published();

        $roots = Category::roots()
            ->withCount(['products' => $published])
            ->with(['children' => fn ($query) => $query->withCount(['products' => $published])])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        foreach ($roots as $root) {
            $root->products_count += $root->children->sum('products_count');
        }

        return CategoryResource::collection($roots);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $categorySlug = $request->query('category');

        $products = Product::published()
            ->with('category.parent')
            ->search($request->query('search'))
            ->when(is_string($categorySlug) && $categorySlug !== '', fn ($query) => $query->whereHas('category', fn ($category) => $category
                ->where('slug', $categorySlug)
                ->orWhereHas('parent', fn ($parent) => $parent->where('slug', $categorySlug))))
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

        $rootId = $product->category->parent_id ?? $product->category_id;

        $related = Product::published()
            ->with('category.parent')
            ->whereIn('category_id', Category::query()->where('id', $rootId)->orWhere('parent_id', $rootId)->pluck('id'))
            ->whereKeyNot($product->getKey())
            ->sort('latest')
            ->limit(self::RELATED_LIMIT)
            ->get();

        return ProductResource::collection($related);
    }

    private function findPublished(string $slug): Product
    {
        return Product::published()->with('category.parent')->where('slug', $slug)->firstOrFail();
    }
}
