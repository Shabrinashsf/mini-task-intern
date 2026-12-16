<?php

namespace Tests\Feature;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_subcategory_can_be_created_under_a_root_category(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $root = Category::factory()->create();

        $this->postJson('/api/admin/categories', ['name' => 'Atap Uji', 'parent_id' => $root->id])
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $root->id)
            ->assertJsonPath('data.parent.name', $root->name);
    }

    public function test_subcategory_cannot_have_its_own_subcategory(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();

        $this->postJson('/api/admin/categories', ['name' => 'Cucu', 'parent_id' => $child->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_category_with_subcategories_cannot_become_a_subcategory(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $root = Category::factory()->create();
        $other = Category::factory()->create();
        Category::factory()->childOf($root)->create();

        $this->putJson("/api/admin/categories/{$root->id}", ['name' => $root->name, 'parent_id' => $other->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_category_with_subcategories_cannot_be_deleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $root = Category::factory()->create();
        Category::factory()->childOf($root)->create();

        $this->deleteJson("/api/admin/categories/{$root->id}")
            ->assertConflict()
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'subkategori'));

        $this->assertModelExists($root);
    }

    public function test_catalog_filter_by_root_slug_includes_products_of_its_subcategories(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $other = Category::factory()->create();

        Product::factory()->published()->for($root)->create(['name' => 'Langsung Induk']);
        Product::factory()->published()->for($child)->create(['name' => 'Di Sub']);
        Product::factory()->published()->for($other)->create(['name' => 'Kategori Lain']);
        Product::factory()->for($child)->create(['name' => 'Draft Di Sub']);

        $names = collect($this->getJson("/api/catalog/products?category={$root->slug}")->assertOk()->json('data'))->pluck('name');

        $this->assertEqualsCanonicalizing(['Langsung Induk', 'Di Sub'], $names->all());

        $subNames = collect($this->getJson("/api/catalog/products?category={$child->slug}")->json('data'))->pluck('name');

        $this->assertSame(['Di Sub'], $subNames->all());
    }

    public function test_catalog_categories_are_a_tree_counting_only_published_products(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();

        Product::factory()->published()->count(2)->for($child)->create();
        Product::factory()->count(3)->for($child)->create();

        $this->getJson('/api/catalog/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.products_count', 2)
            ->assertJsonPath('data.0.children.0.id', $child->id)
            ->assertJsonPath('data.0.children.0.products_count', 2);
    }

    public function test_admin_product_filter_by_root_includes_subcategory_products(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        Product::factory()->for($child)->create();
        Product::factory()->for(Category::factory()->create())->create();

        $this->getJson("/api/admin/products?category_id={$root->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
