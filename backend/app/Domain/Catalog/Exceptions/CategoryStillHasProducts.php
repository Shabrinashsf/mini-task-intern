<?php

namespace App\Domain\Catalog\Exceptions;

use App\Domain\Catalog\Models\Category;
use DomainException;

class CategoryStillHasProducts extends DomainException
{
    public static function for(Category $category, int $count): self
    {
        return new self(
            "Kategori \"{$category->name}\" masih memiliki {$count} produk. Pindahkan atau hapus produk tersebut terlebih dahulu."
        );
    }
}
