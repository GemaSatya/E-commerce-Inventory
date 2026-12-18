<?php

namespace App\Http\Requests;

class StoreDiscountRequest extends DiscountRequest
{
    protected function updating(): bool
    {
        return false;
    }

    public function rules(): array
    {
        return [
            'percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'percentage.required' => 'Persentase diskon wajib diisi.',
            'percentage.numeric' => 'Persentase diskon harus berupa angka.',
            'percentage.min' => 'Persentase diskon minimal 0.',
            'percentage.max' => 'Persentase diskon maksimal 100.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date_format' => 'Tanggal mulai harus menggunakan format YYYY-MM-DD.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.date_format' => 'Tanggal selesai harus menggunakan format YYYY-MM-DD.',
            'is_active.required' => 'Status diskon wajib diisi.',
            'is_active.boolean' => 'Status diskon harus berupa boolean.',
        ];
    }
}
