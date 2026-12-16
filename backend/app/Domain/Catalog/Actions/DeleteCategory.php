<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Exceptions\CategoryStillHasChildren;
use App\Domain\Catalog\Exceptions\CategoryStillHasProducts;
use App\Domain\Catalog\Models\Category;

class DeleteCategory
{
    public function handle(Category $category): void
    {
        $children = $category->children()->count();

        if ($children > 0) {
            throw CategoryStillHasChildren::for($category, $children);
        }

        $count = $category->products()->count();

        if ($count > 0) {
            throw CategoryStillHasProducts::for($category, $count);
        }

        $category->delete();
    }
}
