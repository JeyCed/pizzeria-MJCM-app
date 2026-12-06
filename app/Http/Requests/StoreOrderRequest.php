<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El acceso por rol ya lo controla el middleware EnsureRole en las rutas.
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['nullable', 'string', 'max:'.config('pizzeria.max_customer')],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.product_size_id' => ['required', 'integer', 'exists:product_sizes,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('pizzeria.max_quantity')],
            'items.*.notes' => ['nullable', 'string', 'max:'.config('pizzeria.max_note')],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Agrega al menos un producto a la orden.',
            'items.min' => 'Agrega al menos un producto a la orden.',
            'payment_method.required' => 'Elige la forma de pago.',
            'payment_method.enum' => 'Elige una forma de pago válida.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'nombre del cliente',
            'payment_method' => 'forma de pago',
            'items' => 'productos',
            'items.*.product_size_id' => 'producto',
            'items.*.quantity' => 'cantidad',
            'items.*.notes' => 'nota',
        ];
    }
}
