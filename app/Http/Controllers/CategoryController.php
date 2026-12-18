<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class CategoryController extends Controller
{
    use ApiResponse;

    #[OA\Get(
        path: '/categories',
        tags: ['Categories'],
        summary: 'Daftar kategori',
        responses: [
            new OA\Response(response: 200, description: 'Daftar kategori terurut menurut nama.'),
        ]
    )]
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get();

        return $this->success(
            CategoryResource::collection($categories)->resolve(),
            'Daftar kategori berhasil diambil.'
        );
    }

    #[OA\Post(
        path: '/categories',
        tags: ['Categories'],
        summary: 'Buat kategori (admin)',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            properties: [new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Elektronik')]
        )),
        responses: [
            new OA\Response(response: 201, description: 'Kategori berhasil dibuat.'),
            new OA\Response(response: 401, description: 'JWT dibutuhkan.'),
            new OA\Response(response: 403, description: 'Hanya admin yang dapat menulis.'),
            new OA\Response(response: 422, description: 'Nama kategori invalid atau duplikat.'),
        ]
    )]
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return $this->success(
            CategoryResource::make($category)->resolve(),
            'Kategori berhasil dibuat.',
            201
        );
    }
}
