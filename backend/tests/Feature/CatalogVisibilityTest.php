<?php

namespace Tests\Feature;

use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_lists_only_published_products(): void
    {
        $published = Product::factory()->published()->create();
        $draft = Product::factory()->create();
        $archived = Product::factory()->archived()->create();

        $ids = $this->getJson('/api/catalog/products')
            ->assertOk()
            ->json('data.*.id');

        $this->assertSame([$published->id], $ids);
        $this->assertNotContains($draft->id, $ids);
        $this->assertNotContains($archived->id, $ids);
    }

    public function test_detail_of_unpublished_product_returns_404_even_when_slug_is_known(): void
    {
        $draft = Product::factory()->create();

        $this->getJson("/api/catalog/products/{$draft->slug}")
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_publishing_from_admin_is_reflected_in_catalog_immediately(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/catalog/products/{$product->slug}")->assertNotFound();

        $this->patchJson("/api/admin/products/{$product->id}/status", ['status' => 'published'])
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $this->getJson("/api/catalog/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);

        $this->patchJson('/api/admin/products/status', ['ids' => [$product->id], 'status' => 'archived'])
            ->assertOk()
            ->assertJsonPath('updated', 1);

        $this->getJson("/api/catalog/products/{$product->slug}")->assertNotFound();
    }
}
