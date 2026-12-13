<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama_pembeli' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'address_id' => [
                'nullable',
                'integer',
                Rule::exists('user_addresses', 'id')->where('user_id', $this->user()->id),
            ],
            'nama_penerima' => ['required_without:address_id', 'nullable', 'string', 'max:255'],
            'phone_penerima' => ['required_without:address_id', 'nullable', 'string', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'alamat' => ['required_without:address_id', 'nullable', 'string', 'max:500'],
            'provinsi' => ['required_without:address_id', 'nullable', 'string', 'max:100'],
            'kota' => ['required_without:address_id', 'nullable', 'string', 'max:100'],
            'kode_pos' => ['required_without:address_id', 'nullable', 'digits_between:5,10'],
            'label' => ['nullable', 'string', 'max:50'],
            'save_address' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'shipping_rate_id' => ['required', 'integer', 'exists:shipping_rates,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pembeli' => 'contact name',
            'phone' => 'contact phone',
            'address_id' => 'saved address',
            'nama_penerima' => 'recipient name',
            'phone_penerima' => 'recipient phone',
            'alamat' => 'delivery address',
            'provinsi' => 'province',
            'kota' => 'city',
            'kode_pos' => 'postal code',
            'shipping_rate_id' => 'shipping option',
        ];
    }
}
