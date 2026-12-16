<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $counts = Product::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = collect(ProductStatus::cases())
            ->mapWithKeys(fn (ProductStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]);

        $latest = Product::with('category.parent')->sort('latest')->limit(5)->get();

        $lowStock = Product::with('category.parent')
            ->where('status', '!=', ProductStatus::Archived)
            ->where('stock', '<=', Product::LOW_STOCK_THRESHOLD)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get();

        $perRoot = Product::query()
            ->toBase()
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('coalesce(categories.parent_id, categories.id) as root_id')
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when products.status = ? then 1 else 0 end) as published', [ProductStatus::Published->value])
            ->groupBy('root_id')
            ->get()
            ->keyBy('root_id');

        $byCategory = Category::roots()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'total' => (int) ($perRoot[$category->id]->total ?? 0),
                'published' => (int) ($perRoot[$category->id]->published ?? 0),
            ]);

        $active = Product::query()->where('status', '!=', ProductStatus::Archived);

        return response()->json([
            'data' => [
                'total_products' => $byStatus->sum(),
                'total_categories' => Category::roots()->count(),
                'total_subcategories' => Category::whereNotNull('parent_id')->count(),
                'out_of_stock_count' => (clone $active)->where('stock', 0)->count(),
                'low_stock_count' => (clone $active)->where('stock', '>', 0)->where('stock', '<=', Product::LOW_STOCK_THRESHOLD)->count(),
                'published_inventory_value' => (int) Product::published()->sum(DB::raw('price * stock')),
                'products_by_category' => $byCategory,
                'products_by_status' => $byStatus,
                'latest_products' => ProductResource::collection($latest),
                'low_stock_products' => ProductResource::collection($lowStock),
                'low_stock_threshold' => Product::LOW_STOCK_THRESHOLD,
            ],
        ]);
    }
}
