<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiscountManagementTest extends TestCase
{
    public function test_admin_can_create_and_list_product_discounts(): void
    {
        $product = $this->makeProduct();

        $this->withAdminToken()
            ->postJson("/api/products/{$product->id}/discounts", [
                'percentage' => '15.00',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.product_id', $product->id)
            ->assertJsonPath('data.percentage', '15.00');

        $this->withAdminToken()
            ->getJson("/api/products/{$product->id}/discounts")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_id', $product->id);
    }

    public function test_admin_can_update_and_delete_a_discount(): void
    {
        $discount = $this->makeDiscount();

        $this->withAdminToken()
            ->putJson("/api/discounts/{$discount->id}", [
                'percentage' => '20.00',
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.percentage', '20.00')
            ->assertJsonPath('data.is_active', false);

        $this->withAdminToken()
            ->deleteJson("/api/discounts/{$discount->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Diskon berhasil dihapus.');

        $this->assertDatabaseMissing('discounts', ['id' => $discount->id]);
    }

    public function test_discount_validation_rejects_percentage_outside_range_and_invalid_dates(): void
    {
        $product = $this->makeProduct();

        $this->withAdminToken()
            ->postJson("/api/products/{$product->id}/discounts", [
                'percentage' => '100.01',
                'start_date' => '2026-12-31',
                'end_date' => '2026-01-01',
                'is_active' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['percentage', 'end_date']);
    }

    public function test_active_overlapping_discounts_are_rejected(): void
    {
        $discount = $this->makeDiscount([
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $this->withAdminToken()
            ->postJson("/api/products/{$discount->product_id}/discounts", [
                'percentage' => '10.00',
                'start_date' => '2026-06-30',
                'end_date' => '2026-12-31',
                'is_active' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);

        $this->assertSame(1, Discount::where('product_id', $discount->product_id)->count());
    }

    public function test_updating_discount_to_overlap_another_active_period_is_rejected(): void
    {
        $product = $this->makeProduct();
        $first = $this->makeDiscount([
            'product_id' => $product->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'is_active' => true,
        ]);
        $second = $this->makeDiscount([
            'product_id' => $product->id,
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $this->withAdminToken()
            ->putJson("/api/discounts/{$second->id}", [
                'start_date' => '2026-03-31',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);

        $this->assertDatabaseHas('discounts', [
            'id' => $second->id,
            'start_date' => '2026-04-01',
        ]);
        $this->assertDatabaseHas('discounts', ['id' => $first->id]);
    }

    public function test_inactive_overlapping_discounts_are_allowed(): void
    {
        $product = $this->makeProduct();
        $this->makeDiscount([
            'product_id' => $product->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);

        $this->withAdminToken()
            ->postJson("/api/products/{$product->id}/discounts", [
                'percentage' => '5.00',
                'start_date' => '2026-06-01',
                'end_date' => '2026-07-01',
                'is_active' => false,
            ])
            ->assertCreated();
    }

    public function test_product_resource_includes_discounted_price_only_for_active_discount_today(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        try {
            $product = $this->makeProduct(['price' => '199.99']);
            $this->makeDiscount([
                'product_id' => $product->id,
                'percentage' => '12.50',
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-15',
                'is_active' => true,
            ]);

            $this->getJson("/api/products/{$product->id}")
                ->assertOk()
                ->assertJsonPath('data.price', '199.99')
                ->assertJsonPath('data.discounted_price', '174.99');

            $products = $this->getJson('/api/products?per_page=500')->assertOk()->json('data');
            $listedProduct = collect($products)->firstWhere('id', $product->id);
            $this->assertSame('174.99', $listedProduct['discounted_price']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_inactive_or_out_of_date_discounts_have_no_discounted_price(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        try {
            $product = $this->makeProduct(['price' => '100.00']);
            $this->makeDiscount([
                'product_id' => $product->id,
                'percentage' => '25.00',
                'start_date' => '2026-06-01',
                'end_date' => '2026-06-30',
                'is_active' => false,
            ]);

            $this->getJson("/api/products/{$product->id}")
                ->assertOk()
                ->assertJsonPath('data.discounted_price', null);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_inventory_value_uses_original_price_when_a_discount_is_active(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        try {
            $product = $this->makeProduct([
                'price' => '100.00',
                'stock_quantity' => 2,
            ]);
            $this->makeDiscount([
                'product_id' => $product->id,
                'percentage' => '50.00',
                'start_date' => '2026-06-15',
                'end_date' => '2026-06-15',
                'is_active' => true,
            ]);

            $manualValue = number_format((float) DB::table('products')
                ->selectRaw('CAST(COALESCE(SUM(price * stock_quantity), 0) AS DECIMAL(30, 2)) AS total_value')
                ->value('total_value'), 2, '.', '');

            $this->getJson('/api/inventory/value')
                ->assertOk()
                ->assertJsonPath('data.total_value', $manualValue);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_discount_endpoints_require_admin_authentication(): void
    {
        $product = $this->makeProduct();

        $this->getJson("/api/products/{$product->id}/discounts")
            ->assertUnauthorized();
    }

    private function makeProduct(array $attributes = []): Product
    {
        $category = Category::factory()->create();

        return Product::factory()->create(array_merge([
            'category_id' => $category->id,
        ], $attributes));
    }

    private function makeDiscount(array $attributes = []): Discount
    {
        $product = isset($attributes['product_id'])
            ? Product::findOrFail($attributes['product_id'])
            : $this->makeProduct();

        return Discount::create(array_merge([
            'product_id' => $product->id,
            'percentage' => '10.00',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ], $attributes));
    }
}
