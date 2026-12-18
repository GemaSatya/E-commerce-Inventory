<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscountService
{
    public function create(int $productId, array $attributes): Discount
    {
        return DB::transaction(function () use ($productId, $attributes): Discount {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            $this->ensureNoActiveOverlap(
                $product->id,
                $attributes['start_date'],
                $attributes['end_date'],
                (bool) $attributes['is_active']
            );

            return $product->discounts()->create($attributes);
        });
    }

    public function update(int $discountId, array $attributes): Discount
    {
        $productId = Discount::query()->findOrFail($discountId)->product_id;

        return DB::transaction(function () use ($discountId, $productId, $attributes): Discount {
            Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            $discount = Discount::query()
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->findOrFail($discountId);

            $candidate = array_merge($discount->getAttributes(), $attributes);

            $this->ensureNoActiveOverlap(
                $productId,
                $candidate['start_date'],
                $candidate['end_date'],
                (bool) $candidate['is_active'],
                $discount->id
            );

            $discount->update($attributes);

            return $discount->refresh();
        });
    }

    private function ensureNoActiveOverlap(
        int $productId,
        string $startDate,
        string $endDate,
        bool $isActive,
        ?int $ignoreDiscountId = null
    ): void {
        if ($startDate > $endDate) {
            throw ValidationException::withMessages([
                'end_date' => ['Tanggal selesai tidak boleh sebelum tanggal mulai.'],
            ]);
        }

        if (! $isActive) {
            return;
        }

        $overlapExists = Discount::query()
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->when($ignoreDiscountId !== null, fn ($query) => $query->where('id', '<>', $ignoreDiscountId))
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'is_active' => ['Periode diskon aktif tidak boleh tumpang tindih.'],
            ]);
        }
    }
}
