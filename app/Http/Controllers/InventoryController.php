<?php

namespace App\Http\Controllers;

use App\Http\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class InventoryController extends Controller
{
    use ApiResponse;

    #[OA\Get(
        path: '/inventory/value',
        tags: ['Inventory'],
        summary: 'Hitung nilai inventaris berdasarkan harga asli',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Total nilai, jumlah produk, dan jumlah unit stok.'
            ),
        ]
    )]
    public function value(): JsonResponse
    {
        $totals = DB::table('products')
            ->selectRaw(
                'CAST(COALESCE(SUM(price * stock_quantity), 0) AS DECIMAL(30, 2)) AS total_value,
                COUNT(*) AS total_products,
                COALESCE(SUM(stock_quantity), 0) AS total_stock_items'
            )
            ->first();

        return $this->success([
            'total_value' => number_format((float) $totals->total_value, 2, '.', ''),
            'total_products' => (int) $totals->total_products,
            'total_stock_items' => (int) $totals->total_stock_items,
        ], 'Nilai inventaris berhasil dihitung.');
    }
}
