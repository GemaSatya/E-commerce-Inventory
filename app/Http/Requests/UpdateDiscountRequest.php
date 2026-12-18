<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class UpdateDiscountRequest extends DiscountRequest
{
    protected function updating(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'percentage' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'start_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'end_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            if (! $this->hasAny(['percentage', 'start_date', 'end_date', 'is_active'])) {
                $validator->errors()->add('discount', 'Minimal satu field diskon harus dikirim.');
            }
        });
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
