<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\SearchProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Http\Resources\ProductResource;
use App\Http\Traits\ApiResponse;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    use ApiResponse;

    #[OA\Get(
        path: '/products',
        tags: ['Products'],
        summary: 'Daftar produk berhalaman',
        parameters: [
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        ],
        responses: [new OA\Response(response: 200, description: 'Daftar produk dan metadata pagination.')]
    )]
    public function index(Request $request): JsonResponse
    {
        return $this->paginatedProducts(
            Product::query()->with(['category', 'activeDiscount']),
            $request,
            'Daftar produk berhasil diambil.'
        );
    }

    #[OA\Get(
        path: '/products/search',
        tags: ['Products'],
        summary: 'Cari dan filter produk',
        parameters: [
            new OA\Parameter(name: 'name', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Produk hasil pencarian.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ]
    )]
    public function search(SearchProductRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $query = Product::query()
            ->with(['category', 'activeDiscount'])
            ->searchByName($filters['name'] ?? null)
            ->filterByCategory(
                isset($filters['category_id']) ? (int) $filters['category_id'] : null
            );

        return $this->paginatedProducts(
            $query,
            $request,
            'Hasil pencarian produk berhasil diambil.'
        );
    }

    #[OA\Post(
        path: '/products/update-stock',
        tags: ['Products'],
        summary: 'Kurangi stok setelah penjualan (admin)',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['product_id', 'quantity_sold'],
            properties: [
                new OA\Property(property: 'product_id', type: 'integer', example: 1),
                new OA\Property(property: 'quantity_sold', type: 'integer', minimum: 1, example: 5),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Stok berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 404, description: 'Produk tidak ditemukan.'),
            new OA\Response(response: 409, description: 'Stok tidak mencukupi.'),
            new OA\Response(response: 422, description: 'Validasi gagal.'),
        ]
    )]
    public function updateStock(UpdateStockRequest $request, StockService $stockService): JsonResponse
    {
        $validated = $request->validated();

        try {
            $stock = $stockService->sell(
                (int) $validated['product_id'],
                (int) $validated['quantity_sold']
            );
        } catch (InsufficientStockException $exception) {
            return $this->error('Stok tidak mencukupi.', 409, [
                'stock_available' => [$exception->availableStock],
            ]);
        }

        return $this->success($stock, 'Stok produk berhasil diperbarui.');
    }

    #[OA\Post(
        path: '/products',
        tags: ['Products'],
        summary: 'Buat produk (admin)',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'price', 'stock_quantity', 'category_id'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Keyboard'),
                new OA\Property(property: 'price', type: 'number', format: 'float', minimum: 0, example: 250000),
                new OA\Property(property: 'stock_quantity', type: 'integer', minimum: 0, example: 20),
                new OA\Property(property: 'category_id', type: 'integer', example: 1),
            ]
        )),
        responses: [
            new OA\Response(response: 201, description: 'Produk berhasil dibuat.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 422, description: 'Validasi gagal.'),
        ]
    )]
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());
        $product->load(['category', 'activeDiscount']);

        return $this->success(
            ProductResource::make($product)->resolve(),
            'Produk berhasil dibuat.',
            201
        );
    }

    #[OA\Get(
        path: '/products/{id}',
        tags: ['Products'],
        summary: 'Detail produk',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Detail produk termasuk kategori dan harga diskon bila berlaku.'),
            new OA\Response(response: 404, description: 'Produk tidak ditemukan.'),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $product = Product::query()
            ->with(['category', 'activeDiscount'])
            ->findOrFail($id);

        return $this->success(
            ProductResource::make($product)->resolve(),
            'Detail produk berhasil diambil.'
        );
    }

    #[OA\Put(
        path: '/products/{id}',
        tags: ['Products'],
        summary: 'Perbarui produk secara parsial (admin)',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Keyboard Pro'),
                new OA\Property(property: 'price', type: 'number', minimum: 0, example: 300000),
                new OA\Property(property: 'stock_quantity', type: 'integer', minimum: 0, example: 15),
                new OA\Property(property: 'category_id', type: 'integer', example: 1),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Produk berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 404, description: 'Produk tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Validasi gagal.'),
        ]
    )]
    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $product->update($request->validated());
        $product->load(['category', 'activeDiscount']);

        return $this->success(
            ProductResource::make($product)->resolve(),
            'Produk berhasil diperbarui.'
        );
    }

    #[OA\Delete(
        path: '/products/{id}',
        tags: ['Products'],
        summary: 'Hapus produk (admin)',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Produk berhasil dihapus.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 404, description: 'Produk tidak ditemukan.'),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $product->delete();

        return $this->success(null, 'Produk berhasil dihapus.');
    }

    private function paginatedProducts(Builder $query, Request $request, string $message): JsonResponse
    {
        $perPage = $request->integer('per_page', 15);
        $products = $query->paginate($perPage > 0 ? $perPage : 15);

        return $this->success(
            ProductResource::collection($products->getCollection())->resolve(),
            $message,
            200,
            [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ]
        );
    }
}
