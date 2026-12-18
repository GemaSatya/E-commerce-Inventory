<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    public function test_store_creates_product_and_returns_201_with_category(): void
    {
        $category = Category::factory()->create();

        $this->withAdminToken()
            ->postJson('/api/products', [
                'name' => 'Product '.Str::uuid(),
                'price' => '12500.50',
                'stock_quantity' => 12,
                'category_id' => $category->id,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.price', '12500.50')
            ->assertJsonPath('data.stock_quantity', 12)
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.category.name', $category->name);
    }

    public function test_index_paginates_by_default_and_includes_eager_loaded_category(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(16)->create(['category_id' => $category->id]);

        $response = $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', Product::count());

        $this->assertCount(15, $response->json('data'));
        $categoryId = $response->json('data.0.category.id');
        $this->assertNotNull($categoryId);
        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'name' => $response->json('data.0.category.name'),
        ]);
    }

    public function test_index_accepts_a_custom_page_size(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(3)->create(['category_id' => $category->id]);

        $this->getJson('/api/products?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');
    }

    public function test_show_returns_product_with_category(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.category.id', $category->id);
    }

    public function test_update_accepts_partial_payload_and_returns_updated_product(): void
    {
        $product = Product::factory()->create([
            'name' => 'Old name',
            'price' => '1500.00',
            'stock_quantity' => 10,
        ]);

        $this->withAdminToken()
            ->putJson("/api/products/{$product->id}", ['name' => 'New name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.price', '1500.00')
            ->assertJsonPath('data.stock_quantity', 10);
    }

    public function test_destroy_deletes_product_and_returns_confirmation(): void
    {
        $product = Product::factory()->create();

        $this->withAdminToken()
            ->deleteJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Produk berhasil dihapus.')
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_show_update_and_destroy_return_404_for_missing_products(): void
    {
        $missingId = 99999999;

        $this->getJson("/api/products/{$missingId}")->assertNotFound();
        $this->withAdminToken()
            ->putJson("/api/products/{$missingId}", ['name' => 'Missing'])
            ->assertNotFound();
        $this->withAdminToken()
            ->deleteJson("/api/products/{$missingId}")
            ->assertNotFound();
    }
}
