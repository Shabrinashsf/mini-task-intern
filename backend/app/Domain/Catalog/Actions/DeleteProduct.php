<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\ProductImageStorage;

class DeleteProduct
{
    public function __construct(private ProductImageStorage $images) {}

    public function handle(Product $product): void
    {
        $path = $product->image_path;

        $product->delete();

        $this->images->delete($path);
    }
}
