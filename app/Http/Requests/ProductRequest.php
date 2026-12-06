<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Sirve para crear y para editar un producto (con sus tamaños y precios). */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('products', 'name')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:200'],
            'active' => ['sometimes', 'boolean'],
            'badges' => ['nullable', 'array', 'max:4'],
            'badges.*' => ['string', Rule::in(array_keys(config('pizzeria.badges')))],

            'sizes' => ['required', 'array', 'min:1', 'max:10'],
            'sizes.*.id' => ['nullable', 'integer'],
            'sizes.*.name' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'sizes.*.price' => ['required', 'numeric', 'min:0.01', 'max:99999.99', 'decimal:0,2'],
            'sizes.*.active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'sizes.required' => 'Agrega al menos un tamaño con su precio.',
            'sizes.min' => 'Agrega al menos un tamaño con su precio.',
            'name.unique' => 'Ya existe un producto con ese nombre.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'category_id' => 'categoría',
            'description' => 'descripción',
            'sizes' => 'tamaños',
            'sizes.*.name' => 'nombre del tamaño',
            'sizes.*.price' => 'precio',
        ];
    }
}
