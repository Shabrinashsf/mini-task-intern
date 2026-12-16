<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\Actions\BulkChangeProductStatus;
use App\Domain\Catalog\Actions\ChangeProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkProductStatusRequest;
use App\Http\Requests\Admin\ProductStatusRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;

class ProductStatusController extends Controller
{
    public function update(ProductStatusRequest $request, Product $product, ChangeProductStatus $changeStatus): ProductResource
    {
        $product = $changeStatus->handle($product, $request->status());

        return new ProductResource($product->load('category'));
    }

    public function bulk(BulkProductStatusRequest $request, BulkChangeProductStatus $changeStatus): JsonResponse
    {
        $status = $request->status();
        $updated = $changeStatus->handle($request->validated('ids'), $status);

        return response()->json([
            'message' => "{$updated} produk diubah menjadi {$status->label()}.",
            'updated' => $updated,
        ]);
    }
}
