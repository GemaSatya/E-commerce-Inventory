<?php

namespace Tests\Feature;

use App\Http\Requests\SearchProductRequest;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Models\Category;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FormRequestValidationTest extends TestCase
{
    public function test_store_category_returns_json_validation_errors(): void
    {
        Route::post('/test/store-category', function (StoreCategoryRequest $request) {
            return response()->json(['success' => true]);
        });

        $this->post('/test/store-category', ['name' => '   '])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Data yang dikirim tidak valid.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['name'],
            ]);
    }

    public function test_store_category_rejects_duplicate_name(): void
    {
        $category = Category::factory()->create();

        Route::post('/test/store-category-duplicate', function (StoreCategoryRequest $request) {
            return response()->json(['success' => true]);
        });

        $this->post('/test/store-category-duplicate', ['name' => $category->name])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_store_product_returns_json_validation_errors(): void
    {
        Route::post('/test/store-product', function (StoreProductRequest $request) {
            return response()->json(['success' => true]);
        });

        $this->post('/test/store-product', [
            'name' => 'Produk',
            'price' => -1,
            'stock_quantity' => -5,
            'category_id' => 999999,
        ])
            ->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['price', 'stock_quantity', 'category_id'],
            ]);
    }

    public function test_update_product_allows_partial_valid_payload_but_rejects_invalid_fields(): void
    {
        Route::put('/test/update-product', function (UpdateProductRequest $request) {
            return response()->json(['success' => true]);
        });

        $this->put('/test/update-product', ['name' => 'Nama Baru'])
            ->assertOk();

        $this->put('/test/update-product', [
            'price' => -100,
            'stock_quantity' => -1,
        ])
            ->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['price', 'stock_quantity'],
            ]);
    }

    public function test_update_stock_returns_json_validation_errors(): void
    {
        Route::post('/test/update-stock', function (UpdateStockRequest $request) {
            return response()->json(['success' => true]);
        });

        $this->post('/test/update-stock', [
            'product_id' => 999999,
            'quantity_sold' => 0,
        ])
            ->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['product_id', 'quantity_sold'],
            ]);
    }

    public function test_search_product_rejects_invalid_category(): void
    {
        Route::get('/test/search-product', function (SearchProductRequest $request) {
            return response()->json(['success' => true]);
        });

        $this->get('/test/search-product?category_id=999999')
            ->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['category_id'],
            ]);
    }
}
