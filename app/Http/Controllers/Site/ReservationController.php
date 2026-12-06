<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReservationRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;

class ReservationController extends Controller
{
    public function store(ReservationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['website']);

        $reservation = Reservation::create($data);

        $when = $reservation->reserved_for->translatedFormat('l j \d\e F');

        return redirect(route('home').'#reservaciones')->with(
            'reserved',
            "¡Listo, {$reservation->name}! Recibimos tu solicitud para el {$when} a las {$reservation->reserved_time}. Te confirmaremos por teléfono."
        );
    }
}
