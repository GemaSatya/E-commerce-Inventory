<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscountRequest;
use App\Http\Requests\UpdateDiscountRequest;
use App\Http\Resources\DiscountResource;
use App\Http\Traits\ApiResponse;
use App\Models\Discount;
use App\Models\Product;
use App\Services\DiscountService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class DiscountController extends Controller
{
    use ApiResponse;

    #[OA\Get(
        path: '/products/{id}/discounts',
        tags: ['Discounts'],
        summary: 'Daftar diskon produk (admin)',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Daftar diskon produk.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat mengakses.'),
            new OA\Response(response: 404, description: 'Produk tidak ditemukan.'),
        ]
    )]
    public function index(int $id): JsonResponse
    {
        $product = Product::query()->findOrFail($id);
        $discounts = $product->discounts()->orderByDesc('start_date')->get();

        return $this->success(
            DiscountResource::collection($discounts)->resolve(),
            'Daftar diskon berhasil diambil.'
        );
    }

    #[OA\Post(
        path: '/products/{id}/discounts',
        tags: ['Discounts'],
        summary: 'Buat diskon produk (admin)',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['percentage', 'start_date', 'end_date', 'is_active'],
            properties: [
                new OA\Property(property: 'percentage', type: 'number', format: 'float', minimum: 0, maximum: 100, example: 15),
                new OA\Property(property: 'start_date', type: 'string', format: 'date', example: '2026-12-01'),
                new OA\Property(property: 'end_date', type: 'string', format: 'date', example: '2026-12-31'),
                new OA\Property(property: 'is_active', type: 'boolean', example: true),
            ]
        )),
        responses: [
            new OA\Response(response: 201, description: 'Diskon berhasil dibuat.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 404, description: 'Produk tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Validasi gagal atau periode aktif tumpang tindih.'),
        ]
    )]
    public function store(StoreDiscountRequest $request, int $id, DiscountService $discountService): JsonResponse
    {
        $discount = $discountService->create($id, $request->validated());

        return $this->success(
            DiscountResource::make($discount)->resolve(),
            'Diskon berhasil dibuat.',
            201
        );
    }

    #[OA\Put(
        path: '/discounts/{id}',
        tags: ['Discounts'],
        summary: 'Perbarui diskon (admin)',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'percentage', type: 'number', format: 'float', minimum: 0, maximum: 100, example: 20),
                new OA\Property(property: 'start_date', type: 'string', format: 'date', example: '2026-12-01'),
                new OA\Property(property: 'end_date', type: 'string', format: 'date', example: '2026-12-31'),
                new OA\Property(property: 'is_active', type: 'boolean', example: false),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Diskon berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 404, description: 'Diskon tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Validasi gagal atau periode aktif tumpang tindih.'),
        ]
    )]
    public function update(UpdateDiscountRequest $request, int $id, DiscountService $discountService): JsonResponse
    {
        $discount = $discountService->update($id, $request->validated());

        return $this->success(
            DiscountResource::make($discount)->resolve(),
            'Diskon berhasil diperbarui.'
        );
    }

    #[OA\Delete(
        path: '/discounts/{id}',
        tags: ['Discounts'],
        summary: 'Hapus diskon (admin)',
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Diskon berhasil dihapus.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menghapus.'),
            new OA\Response(response: 404, description: 'Diskon tidak ditemukan.'),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $discount = Discount::query()->findOrFail($id);
        $discount->delete();

        return $this->success(null, 'Diskon berhasil dihapus.');
    }
}
