<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Tests\TestCase;

class InventoryValueTest extends TestCase
{
    public function test_inventory_value_returns_aggregated_totals(): void
    {
        $beforeValue = (float) Product::query()
            ->selectRaw('COALESCE(SUM(price * stock_quantity), 0) AS total_value')
            ->value('total_value');
        $beforeProducts = Product::count();
        $beforeStockItems = (int) Product::sum('stock_quantity');

        $category = Category::factory()->create();
        Product::factory()->create([
            'price' => '10.25',
            'stock_quantity' => 2,
            'category_id' => $category->id,
        ]);
        Product::factory()->create([
            'price' => '3.10',
            'stock_quantity' => 4,
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/inventory/value')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_value', number_format($beforeValue + 32.90, 2, '.', ''))
            ->assertJsonPath('data.total_products', $beforeProducts + 2)
            ->assertJsonPath('data.total_stock_items', $beforeStockItems + 6);
        $this->assertMatchesRegularExpression('/^-?\d+\.\d{2}$/', $response->json('data.total_value'));
    }
}
