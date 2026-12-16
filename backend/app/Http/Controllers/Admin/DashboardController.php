<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;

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

        return response()->json([
            'data' => [
                'total_products' => $byStatus->sum(),
                'total_categories' => Category::roots()->count(),
                'products_by_status' => $byStatus,
                'latest_products' => ProductResource::collection($latest),
                'low_stock_products' => ProductResource::collection($lowStock),
                'low_stock_threshold' => Product::LOW_STOCK_THRESHOLD,
            ],
        ]);
    }
}
