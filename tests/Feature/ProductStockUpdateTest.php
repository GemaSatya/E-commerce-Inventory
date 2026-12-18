<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

class ProductStockUpdateTest extends TestCase
{
    public function test_update_stock_decrements_stock_and_returns_stock_details(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->withAdminToken()
            ->postJson('/api/products/update-stock', [
                'product_id' => $product->id,
                'quantity_sold' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.product_id', $product->id)
            ->assertJsonPath('data.name', $product->name)
            ->assertJsonPath('data.stok_sebelumnya', 10)
            ->assertJsonPath('data.quantity_sold', 4)
            ->assertJsonPath('data.stok_sekarang', 6);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 6,
        ]);
    }

    public function test_update_stock_conflict_does_not_change_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);

        $this->withAdminToken()
            ->postJson('/api/products/update-stock', [
                'product_id' => $product->id,
                'quantity_sold' => 4,
            ])
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Stok tidak mencukupi.')
            ->assertJsonPath('errors.stock_available.0', 3);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 3,
        ]);
    }
}
