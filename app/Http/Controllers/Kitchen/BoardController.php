<?php

namespace App\Http\Controllers\Kitchen;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class BoardController extends Controller
{
    public function __construct(private OrderService $orders) {}

    /** Tablero de cocina: columnas Pendientes / En preparación / Listas. */
    public function index(): View
    {
        $orders = $this->orders->active();

        return view('kitchen.board', [
            'orders' => $orders,
            'signature' => OrderService::signature($orders),
            'watch' => $this->watch($orders),
        ]);
    }

    /** Lo consulta el navegador cada pocos segundos (polling) para actualizar el tablero. */
    public function live(): JsonResponse
    {
        $orders = $this->orders->active();

        return response()->json([
            'signature' => OrderService::signature($orders),
            'watch' => $this->watch($orders),
            'html' => view('kitchen._board', ['orders' => $orders])->render(),
        ]);
    }

    /** Órdenes ya entregadas, las más recientes primero. */
    public function history(): View
    {
        $orders = Order::query()
            ->where('status', OrderStatus::Entregada->value)
            ->with('items')
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('kitchen.history', ['orders' => $orders]);
    }

    /** Números de orden "nuevas" que merecen aviso sonoro: las pendientes. */
    private function watch($orders): array
    {
        return $orders->filter(fn ($o) => $o->status === OrderStatus::Pendiente)
            ->map(fn ($o) => $o->number)->values()->all();
    }
}
