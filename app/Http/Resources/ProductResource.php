<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'stock_quantity' => $this->stock_quantity,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'discounted_price' => $this->whenLoaded(
                'activeDiscount',
                fn () => $this->activeDiscount === null ? null : $this->calculateDiscountedPrice()
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function calculateDiscountedPrice(): string
    {
        $priceCents = (int) str_replace('.', '', (string) $this->price);
        $percentageBasisPoints = (int) str_replace('.', '', (string) $this->activeDiscount->percentage);
        $discountedCentsNumerator = $priceCents * (10000 - $percentageBasisPoints);
        $discountedCents = intdiv($discountedCentsNumerator, 10000);

        if ($discountedCentsNumerator % 10000 >= 5000) {
            $discountedCents++;
        }

        return intdiv($discountedCents, 100).'.'.str_pad((string) ($discountedCents % 100), 2, '0', STR_PAD_LEFT);
    }
}
