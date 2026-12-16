<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;

class ChangeProductStatus
{
    public function handle(Product $product, ProductStatus $status): Product
    {
        $product->update(['status' => $status]);

        return $product;
    }
}
