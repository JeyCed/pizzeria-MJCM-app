<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el rol lo controla el middleware EnsureRole en las rutas
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:240'],
            'tag' => ['nullable', 'string', 'max:24'],
            'product_size_id' => ['nullable', 'integer', 'exists:product_sizes,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'description' => 'descripción',
            'tag' => 'etiqueta',
            'product_size_id' => 'producto enlazado',
            'sort_order' => 'orden',
        ];
    }
}
