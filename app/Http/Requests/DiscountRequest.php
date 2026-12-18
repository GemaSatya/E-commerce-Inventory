<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasJsonValidationErrors;
use App\Models\Discount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class DiscountRequest extends FormRequest
{
    use HasJsonValidationErrors;

    abstract protected function updating(): bool;

    public function authorize(): bool
    {
        return true;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $dateErrors = array_intersect(
                ['start_date', 'end_date'],
                array_keys($validator->errors()->toArray())
            );

            if ($dateErrors !== []) {
                return;
            }

            $discount = $this->updating()
                ? Discount::query()->find($this->route('id'))
                : null;

            if ($this->updating() && $discount === null) {
                return;
            }

            $startDate = $this->input('start_date', $discount?->start_date?->toDateString());
            $endDate = $this->input('end_date', $discount?->end_date?->toDateString());
            $isActive = $this->has('is_active')
                ? (bool) filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN)
                : ($discount?->is_active ?? false);

            if ($startDate > $endDate) {
                $validator->errors()->add('end_date', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');

                return;
            }

            if (! $isActive) {
                return;
            }

            $productId = $discount?->product_id ?? $this->route('id');

            $overlapExists = Discount::query()
                ->where('product_id', $productId)
                ->where('is_active', true)
                ->whereDate('start_date', '<=', $endDate)
                ->whereDate('end_date', '>=', $startDate)
                ->when($discount !== null, fn ($query) => $query->where('id', '<>', $discount->id))
                ->exists();

            if ($overlapExists) {
                $validator->errors()->add('is_active', 'Periode diskon aktif tidak boleh tumpang tindih.');
            }
        });
    }
}
