<?php

namespace Tests\Feature;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summarises_stock_value_attention_and_categories(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $other = Category::factory()->create();

        Product::factory()->published()->for($child)->create(['price' => 10000, 'stock' => 3]);
        Product::factory()->published()->for($root)->create(['price' => 5000, 'stock' => 0]);
        Product::factory()->for($child)->create(['status' => ProductStatus::Draft, 'price' => 99999, 'stock' => 50]);
        Product::factory()->for($other)->create(['status' => ProductStatus::Archived, 'stock' => 0]);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_products', 4)
            ->assertJsonPath('data.total_categories', 2)
            ->assertJsonPath('data.total_subcategories', 1)
            ->assertJsonPath('data.published_inventory_value', 30000)
            ->assertJsonPath('data.out_of_stock_count', 1)
            ->assertJsonPath('data.low_stock_count', 1)
            ->assertJsonPath('data.products_by_category.0.id', $root->id)
            ->assertJsonPath('data.products_by_category.0.total', 3)
            ->assertJsonPath('data.products_by_category.0.published', 2)
            ->assertJsonPath('data.products_by_category.1.total', 1)
            ->assertJsonPath('data.products_by_category.1.published', 0);
    }
}
