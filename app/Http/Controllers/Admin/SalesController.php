<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    /**
     * Reporte de ventas. Una "venta" es una orden ENTREGADA; el día es el de su creación.
     * Por omisión muestra los últimos 7 días.
     */
    public function index(Request $request): View
    {
        $data = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ], [], ['desde' => 'fecha inicial', 'hasta' => 'fecha final']);

        $to = isset($data['hasta']) ? Carbon::parse($data['hasta'])->startOfDay() : now()->startOfDay();
        $from = isset($data['desde']) ? Carbon::parse($data['desde'])->startOfDay() : $to->copy()->subDays(6);

        if ($from->gt($to)) {
            $from = $to->copy();
        }

        // Tope de un año para que la gráfica siga siendo legible.
        if ($from->diffInDays($to) > 365) {
            $from = $to->copy()->subDays(365);
        }

        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $delivered = fn () => Order::query()
            ->where('status', OrderStatus::Entregada->value)
            ->whereBetween('created_at', $range);

        $totals = $delivered()
            ->selectRaw('count(*) as orders, coalesce(sum(total), 0) as revenue')
            ->first();

        $orderCount = (int) $totals->orders;
        $revenueCents = Money::toCents($totals->revenue);

        $perDay = $delivered()
            ->selectRaw('date(created_at) as day, count(*) as orders, sum(total) as revenue')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        // Un renglón por cada día del rango (con ceros) para que la gráfica no tenga huecos.
        $days = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $key = $d->toDateString();
            $row = $perDay->get($key);
            $days[] = [
                'date' => $d->copy(),
                'orders' => $row ? (int) $row->orders : 0,
                'revenue_cents' => $row ? Money::toCents($row->revenue) : 0,
            ];
        }

        $byPayment = $delivered()
            ->selectRaw('payment_method, count(*) as orders, sum(total) as revenue')
            ->groupBy('payment_method')
            ->orderByDesc('revenue')
            ->get();

        $top = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Entregada->value)
            ->whereBetween('orders.created_at', $range)
            ->select('order_items.product_name as name')
            ->selectRaw('sum(order_items.quantity) as qty, sum(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_name')
            ->orderByDesc('qty')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return view('admin.sales.index', [
            'from' => $from,
            'to' => $to,
            'orderCount' => $orderCount,
            'revenueCents' => $revenueCents,
            'averageCents' => $orderCount > 0 ? (int) round($revenueCents / $orderCount) : 0,
            'days' => $days,
            'maxDayCents' => max([1, ...array_column($days, 'revenue_cents')]),
            'byPayment' => $byPayment,
            'top' => $top,
        ]);
    }
}
