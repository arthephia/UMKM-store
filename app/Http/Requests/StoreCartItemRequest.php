<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // guest boleh berbelanja
    }

    public function rules(): array
    {
        return [
            'varian_produk_id' => ['required', 'integer', 'exists:varian_produks,id'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function messages(): array
    {
        return [
            'varian_produk_id.required' => 'Pilih ukuran dan warna terlebih dahulu.',
            'varian_produk_id.integer' => 'Varian tidak valid.',
            'varian_produk_id.exists' => 'Varian yang dipilih tidak ditemukan.',
            'qty.integer' => 'Jumlah harus berupa angka.',
            'qty.min' => 'Jumlah minimal 1.',
            'qty.max' => 'Maksimal 99 pcs per item.',
        ];
    }
}
