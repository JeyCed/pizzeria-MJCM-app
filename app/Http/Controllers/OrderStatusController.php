<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    /**
     * Cambia el estado de una orden. Lo usan administrador y cocina; las reglas de
     * quién puede hacer cada paso están en OrderService::advance().
     */
    public function __invoke(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        try {
            $service->advance($order, OrderStatus::from($data['status']), $request->user());
        } catch (\DomainException $e) {
            return redirect()->back(fallback: route('panel'))->with('error', $e->getMessage());
        }

        return redirect()->back(fallback: route('panel'))
            ->with('ok', "Orden {$order->number}: {$order->status->label()}.");
    }
}
