<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'string', 'max:255'],
            'last_sync_at' => ['nullable', 'date', 'date_format:Y-m-d\TH:i:s\Z'],
            'data' => ['required', 'array'],
            'data.products' => ['sometimes', 'array'],
            'data.products.*.id' => ['required', 'string', 'uuid'],
            'data.products.*.name' => ['required', 'string', 'max:255'],
            'data.products.*.price' => ['required', 'numeric', 'min:0'],
            'data.products.*.stock' => ['required', 'integer', 'min:0'],
            'data.sales' => ['sometimes', 'array'],
            'data.sales.*.id' => ['required', 'string', 'uuid'],
            'data.sales.*.client_id' => ['nullable', 'string', 'max:255'],
            'data.sales.*.status' => ['required', 'string'],
            'data.sales.*.items' => ['sometimes', 'array'],
            'data.sales.*.items.*.product_id' => ['required', 'string', 'uuid'],
            'data.sales.*.items.*.quantity' => ['required', 'integer', 'min:1'],
            'data.sales.*.items.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
