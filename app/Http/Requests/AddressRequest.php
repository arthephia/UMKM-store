<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'alamat' => ['required', 'string', 'max:500'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'digits_between:5,10'],
            'is_default' => ['nullable', 'boolean'],
            'editing_address' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'label' => 'label alamat',
            'nama_penerima' => 'nama penerima',
            'phone' => 'nomor telepon',
            'alamat' => 'alamat lengkap',
            'provinsi' => 'provinsi',
            'kota' => 'kota',
            'kode_pos' => 'kode pos',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon tidak valid (8–20 digit; boleh memakai +, spasi, tanda hubung).',
            'kode_pos.digits_between' => 'Kode pos harus berupa 5–10 digit angka.',
        ];
    }
}
