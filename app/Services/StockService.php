<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function sell(int $productId, int $quantitySold): array
    {
        return DB::transaction(function () use ($productId, $quantitySold): array {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            $previousStock = $product->stock_quantity;

            if ($quantitySold > $previousStock) {
                throw new InsufficientStockException($previousStock);
            }

            $product->stock_quantity = $previousStock - $quantitySold;
            $product->save();

            return [
                'product_id' => $product->id,
                'name' => $product->name,
                'stok_sebelumnya' => $previousStock,
                'quantity_sold' => $quantitySold,
                'stok_sekarang' => $product->stock_quantity,
            ];
        });
    }
}
