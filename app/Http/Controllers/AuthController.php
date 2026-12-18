<?php

namespace App\Http\Controllers;

use App\Http\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    use ApiResponse;

    #[OA\Post(
        path: '/auth/login',
        tags: ['Authentication'],
        summary: 'Login dan ambil JWT',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Token berhasil diterbitkan.'),
            new OA\Response(response: 401, description: 'Email atau password salah.'),
            new OA\Response(response: 422, description: 'Validasi gagal.'),
        ]
    )]
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return $this->error('Email atau password salah.', 401);
        }

        return $this->tokenResponse($token);
    }

    #[OA\Post(
        path: '/auth/logout',
        tags: ['Authentication'],
        summary: 'Logout dan invalidasi token',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Logout berhasil.'),
            new OA\Response(response: 401, description: 'Token tidak valid atau kedaluwarsa.'),
        ]
    )]
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return $this->success(null, 'Logout berhasil.');
    }

    #[OA\Post(
        path: '/auth/refresh',
        tags: ['Authentication'],
        summary: 'Perbarui JWT',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Token baru diterbitkan.'),
            new OA\Response(response: 401, description: 'Token tidak valid atau kedaluwarsa.'),
        ]
    )]
    public function refresh(): JsonResponse
    {
        return $this->tokenResponse(auth('api')->refresh());
    }

    #[OA\Get(
        path: '/auth/me',
        tags: ['Authentication'],
        summary: 'Ambil profil pengguna terautentikasi',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Profil pengguna.'),
            new OA\Response(response: 401, description: 'Token tidak valid atau kedaluwarsa.'),
        ]
    )]
    public function me(): JsonResponse
    {
        $user = auth('api')->user();

        return $this->success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ], 'Profil pengguna berhasil diambil.');
    }

    private function tokenResponse(string $token): JsonResponse
    {
        return $this->success([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ], 'Autentikasi berhasil.');
    }
}
