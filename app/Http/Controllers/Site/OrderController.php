<?php

namespace App\Http\Controllers\Site;

use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorefrontOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;

/** Pedidos de clientes desde la página pública. */
class OrderController extends Controller
{
    public function store(StorefrontOrderRequest $request, OrderService $orders): RedirectResponse
    {
        $data = $request->validated();

        // El precio y el total SIEMPRE los calcula OrderService con la base de datos;
        // del navegador solo se aceptan ids y cantidades.
        $order = $orders->create(
            user: null,
            customerName: $data['customer_name'],
            lines: array_map(fn ($i) => ['product_size_id' => $i['product_size_id'], 'quantity' => $i['quantity']], $data['items']),
            payment: PaymentMethod::from($data['payment_method']),
            source: OrderSource::Web,
            phone: $data['customer_phone'],
        );

        // Enlace firmado: solo quien hizo el pedido puede ver su seguimiento (no se puede adivinar el número).
        return redirect(URL::signedRoute('shop.track', ['order' => $order->id]))->with('clear_cart', true);
    }

    public function track(Order $order): View
    {
        $order->load('items');

        return view('site.track', [
            'order' => $order,
            'statusUrl' => URL::signedRoute('shop.track.status', ['order' => $order->id]),
        ]);
    }

    public function status(Order $order): JsonResponse
    {
        return response()->json(['status' => $order->status->value, 'label' => $order->status->label()]);
    }
}
