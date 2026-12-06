<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('estado');
        $status = ReservationStatus::tryFrom((string) $filter);

        $reservations = Reservation::query()
            ->when($status, fn ($q) => $q->where('status', $status->value))
            // Sin filtro: lo que viene (hoy en adelante) y lo que aún no se atiende.
            ->when(! $status, fn ($q) => $q->where('reserved_for', '>=', today()->toDateString()))
            ->orderBy('reserved_for')
            ->orderBy('reserved_time')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reservations.index', [
            'reservations' => $reservations,
            'filter' => $status?->value,
            'statuses' => ReservationStatus::cases(),
        ]);
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ReservationStatus::class)],
        ]);

        $reservation->update(['status' => $data['status']]);

        return back()->with('ok', "Reservación de {$reservation->name} marcada como ".ReservationStatus::from($data['status'])->label().'.');
    }
}
