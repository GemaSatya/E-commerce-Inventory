<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'E-commerce Inventory API',
    version: '1.0.0',
    description: 'REST API untuk manajemen kategori, produk, stok, inventaris, diskon, dan autentikasi admin.'
)]
#[OA\Server(url: '/api', description: 'API server')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Masukkan JWT access token.'
)]
final class ApiDocumentation {}
