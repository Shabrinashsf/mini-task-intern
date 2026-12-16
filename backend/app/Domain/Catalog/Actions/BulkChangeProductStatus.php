<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;

class BulkChangeProductStatus
{
    public function handle(array $ids, ProductStatus $status): int
    {
        return Product::query()
            ->whereIn('id', $ids)
            ->where('status', '!=', $status)
            ->update(['status' => $status, 'updated_at' => now()]);
    }
}
