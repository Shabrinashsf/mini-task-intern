<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\ProductImageStorage;
use Illuminate\Http\UploadedFile;
use Throwable;

class UpdateProduct
{
    public function __construct(private ProductImageStorage $images) {}

    public function handle(Product $product, array $data, ?UploadedFile $image = null, bool $removeImage = false): Product
    {
        $oldPath = $product->image_path;
        $newPath = $oldPath;

        if ($image) {
            $newPath = $this->images->store($image);
        } elseif ($removeImage) {
            $newPath = null;
        }

        try {
            $product->update([...$data, 'image_path' => $newPath]);
        } catch (Throwable $e) {
            if ($newPath !== $oldPath) {
                $this->images->delete($newPath);
            }

            throw $e;
        }

        if ($oldPath !== $newPath) {
            $this->images->delete($oldPath);
        }

        return $product;
    }
}
