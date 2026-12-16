<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\ProductImageStorage;
use Illuminate\Http\UploadedFile;
use Throwable;

class CreateProduct
{
    public function __construct(private ProductImageStorage $images) {}

    public function handle(array $data, ?UploadedFile $image = null): Product
    {
        $path = $image ? $this->images->store($image) : null;

        try {
            return Product::create([...$data, 'image_path' => $path]);
        } catch (Throwable $e) {
            $this->images->delete($path);

            throw $e;
        }
    }
}
