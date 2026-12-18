<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasJsonValidationErrors;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStockRequest extends FormRequest
{
    use HasJsonValidationErrors;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity_sold' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.integer' => 'Produk tidak valid.',
            'product_id.exists' => 'Produk tidak ditemukan.',
            'quantity_sold.required' => 'Jumlah yang terjual wajib diisi.',
            'quantity_sold.integer' => 'Jumlah yang terjual harus berupa bilangan bulat.',
            'quantity_sold.min' => 'Jumlah yang terjual minimal 1.',
        ];
    }
}
