<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    public function test_store_creates_category_and_returns_201(): void
    {
        $name = 'Category '.Str::uuid();

        $this->withAdminToken()
            ->postJson('/api/categories', ['name' => $name])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kategori berhasil dibuat.')
            ->assertJsonPath('data.name', $name);

        $this->assertDatabaseHas('categories', ['name' => $name]);
    }

    public function test_index_returns_categories_sorted_by_name(): void
    {
        Category::factory()->create(['name' => 'Sort B '.Str::uuid()]);
        Category::factory()->create(['name' => 'Sort A '.Str::uuid()]);

        $response = $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Daftar kategori berhasil diambil.');

        $expectedNames = Category::query()
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $this->assertSame(
            $expectedNames,
            array_column($response->json('data'), 'name')
        );
    }

    public function test_store_rejects_duplicate_category_name(): void
    {
        $category = Category::factory()->create();

        $this->withAdminToken()
            ->postJson('/api/categories', ['name' => $category->name])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['name']);
    }
}
