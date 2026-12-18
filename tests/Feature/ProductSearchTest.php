<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    public function test_search_matches_name_without_case_sensitivity(): void
    {
        $category = Category::factory()->create();
        $searchTerm = 'SearchProbe'.Str::uuid();
        $first = Product::factory()->create([
            'name' => strtolower($searchTerm).' alpha',
            'category_id' => $category->id,
        ]);
        $second = Product::factory()->create([
            'name' => strtoupper($searchTerm).' beta',
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/products/search?name='.urlencode(strtoupper($searchTerm)))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            array_column($response->json('data'), 'id')
        );
    }

    public function test_search_can_filter_by_category_and_name_together(): void
    {
        $matchingCategory = Category::factory()->create();
        $otherCategory = Category::factory()->create();
        $searchTerm = 'CombinedProbe'.Str::uuid();

        $matchingProduct = Product::factory()->create([
            'name' => $searchTerm.' matching',
            'category_id' => $matchingCategory->id,
        ]);
        Product::factory()->create([
            'name' => $searchTerm.' other category',
            'category_id' => $otherCategory->id,
        ]);
        Product::factory()->create([
            'name' => 'different name',
            'category_id' => $matchingCategory->id,
        ]);

        $response = $this->getJson('/api/products/search?name='.urlencode($searchTerm).'&category_id='.$matchingCategory->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->assertSame([$matchingProduct->id], array_column($response->json('data'), 'id'));
        $this->assertSame($matchingCategory->id, $response->json('data.0.category.id'));
    }

    public function test_search_can_filter_by_category_without_name(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $response = $this->getJson('/api/products/search?category_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->assertSame([$product->id], array_column($response->json('data'), 'id'));
    }

    public function test_search_without_filters_returns_paginated_results(): void
    {
        $this->getJson('/api/products/search')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_search_rejects_unknown_category(): void
    {
        $this->getJson('/api/products/search?category_id=99999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }
}
