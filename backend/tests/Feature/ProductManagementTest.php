<?php

namespace Tests\Feature;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_invalid_product_is_rejected_with_field_errors(): void
    {
        $this->postJson('/api/admin/products', [
            'name' => '',
            'category_id' => 999,
            'price' => -1,
            'stock' => 'banyak',
            'status' => 'hidden',
            'image' => UploadedFile::fake()->create('virus.exe', 10),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category_id', 'price', 'stock', 'status', 'image']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_is_created_with_image_and_unique_slug(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create(['name' => 'Atap Spandek']);

        $response = $this->post('/api/admin/products', [
            'name' => 'Atap Spandek',
            'category_id' => $category->id,
            'price' => 68000,
            'stock' => 10,
            'status' => 'draft',
            'image' => UploadedFile::fake()->image('atap.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'atap-spandek-2')
            ->assertJsonPath('data.price', 68000);

        $path = Product::find($response->json('data.id'))->image_path;
        Storage::disk('public')->assertExists($path);
    }

    public function test_replacing_and_deleting_product_cleans_up_old_image(): void
    {
        $category = Category::factory()->create();
        $id = $this->post('/api/admin/products', [
            'name' => 'Pipa Galvanis',
            'category_id' => $category->id,
            'price' => 285000,
            'stock' => 5,
            'status' => 'published',
            'image' => UploadedFile::fake()->image('lama.jpg'),
        ], ['Accept' => 'application/json'])->json('data.id');

        $oldPath = Product::find($id)->image_path;

        $this->post("/api/admin/products/{$id}", [
            '_method' => 'PUT',
            'name' => 'Pipa Galvanis',
            'category_id' => $category->id,
            'price' => 285000,
            'stock' => 5,
            'status' => 'published',
            'image' => UploadedFile::fake()->image('baru.jpg'),
        ], ['Accept' => 'application/json'])->assertOk();

        $newPath = Product::find($id)->image_path;
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);

        $this->deleteJson("/api/admin/products/{$id}")->assertNoContent();

        Storage::disk('public')->assertMissing($newPath);
        $this->assertDatabaseMissing('products', ['id' => $id]);
    }

    public function test_admin_list_supports_search_filter_and_whitelisted_sort(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->published()->create(['name' => 'Atap Murah', 'price' => 10000]);
        Product::factory()->for($category)->published()->create(['name' => 'Atap Mahal', 'price' => 90000]);
        Product::factory()->create(['name' => 'Atap Draft']);

        $this->getJson("/api/admin/products?search=atap&status=published&category_id={$category->id}&sort=price_desc")
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.name', 'Atap Mahal');

        $this->getJson('/api/admin/products?sort=price;drop table products')->assertOk();
    }
}
