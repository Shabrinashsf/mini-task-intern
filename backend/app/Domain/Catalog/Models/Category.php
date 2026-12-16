<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class Category extends Model
{
    use HasUniqueSlug;

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
