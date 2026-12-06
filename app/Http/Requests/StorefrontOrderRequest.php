<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pedido hecho por un cliente desde la página pública (no necesita iniciar sesión). */
class StorefrontOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** El teléfono se guarda solo con dígitos (10, sin lada de país). */
    protected function prepareForValidation(): void
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input('customer_phone'));

        if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            $digits = substr($digits, 2);
        }

        $this->merge(['customer_phone' => $digits]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:'.config('pizzeria.max_customer')],
            'customer_phone' => ['required', 'regex:/^\d{10}$/'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            // Campo trampa: las personas no lo ven; si un robot lo llena, el pedido se rechaza.
            'website' => ['nullable', 'max:0'],
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.product_size_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('pizzeria.max_quantity')],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.required' => 'Escribe tu teléfono para avisarte cuando esté listo.',
            'customer_phone.regex' => 'Escribe un teléfono de 10 dígitos.',
            'items.required' => 'Tu carrito está vacío. Agrega algo del menú.',
            'items.min' => 'Tu carrito está vacío. Agrega algo del menú.',
            'payment_method.required' => 'Elige cómo vas a pagar al recoger.',
            'payment_method.enum' => 'Elige una forma de pago válida.',
            'website.max' => 'No se pudo enviar el pedido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'nombre',
            'customer_phone' => 'teléfono',
            'payment_method' => 'forma de pago',
            'items' => 'carrito',
            'items.*.product_size_id' => 'producto',
            'items.*.quantity' => 'cantidad',
        ];
    }
}
