<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReservationRequest extends FormRequest
{
    /** Si hay errores, vuelve a la sección del formulario. */
    protected $redirect = '/#reservaciones';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input('phone'));

        if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            $digits = substr($digits, 2);
        }

        $this->merge(['phone' => $digits]);
    }

    public function rules(): array
    {
        $cfg = config('pizzeria.reservations');

        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', 'regex:/^\d{10}$/'],
            'reserved_for' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays((int) $cfg['days_ahead'])->toDateString()],
            'reserved_time' => ['required', Rule::in(Reservation::slots())],
            'party_size' => ['required', 'integer', 'min:1', 'max:'.(int) $cfg['max_party']],
            'notes' => ['nullable', 'string', 'max:200'],
            'website' => ['nullable', 'max:0'], // campo trampa contra robots
        ];
    }

    /** Si la reservación es para hoy, el horario debe quedar al menos 30 minutos adelante. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->any()) {
                    return;
                }

                $when = Carbon::parse($this->input('reserved_for').' '.$this->input('reserved_time'));
                if ($when->lt(now()->addMinutes(30))) {
                    $validator->errors()->add('reserved_time', 'Ese horario ya pasó o es muy pronto. Elige uno más tarde.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Escribe tu teléfono para confirmar la reservación.',
            'phone.regex' => 'Escribe un teléfono de 10 dígitos.',
            'reserved_time.in' => 'Elige un horario de la lista.',
            'website.max' => 'No se pudo enviar la reservación.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'teléfono',
            'reserved_for' => 'fecha',
            'reserved_time' => 'horario',
            'party_size' => 'número de personas',
            'notes' => 'comentarios',
        ];
    }
}
