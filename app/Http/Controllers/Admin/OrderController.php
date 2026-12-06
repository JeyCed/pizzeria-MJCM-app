<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\CatalogService;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    /** Órdenes en curso, con actualización automática. */
    public function index(): View
    {
        $orders = $this->orders->active();

        return view('admin.orders.index', [
            'orders' => $orders,
            'signature' => OrderService::signature($orders),
            'watch' => $this->watch($orders),
        ]);
    }

    public function live(): JsonResponse
    {
        $orders = $this->orders->active();

        return response()->json([
            'signature' => OrderService::signature($orders),
            'watch' => $this->watch($orders),
            'html' => view('admin.orders._active', ['orders' => $orders])->render(),
        ]);
    }

    /** Todas las órdenes con filtros por estado, fechas y búsqueda. */
    public function history(Request $request): View
    {
        $filters = $request->validate([
            'estado' => ['nullable', Rule::enum(OrderStatus::class)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'q' => ['nullable', 'string', 'max:60'],
        ], [], ['estado' => 'estado', 'desde' => 'fecha inicial', 'hasta' => 'fecha final', 'q' => 'búsqueda']);

        $term = $filters['q'] ?? null;

        $orders = Order::query()
            ->withCount('items')
            ->when($filters['estado'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['desde'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($filters['hasta'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', Carbon::parse($v)->endOfDay()))
            ->when($term, function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    $w->where('customer_name', 'like', '%'.$term.'%');
                    if (preg_match('/^#?0*(\d+)$/', $term, $m)) {
                        $w->orWhere('id', (int) $m[1]);
                    }
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.history', ['orders' => $orders, 'filters' => $filters]);
    }

    public function create(CatalogService $catalog): View
    {
        return view('admin.orders.create', [
            'catalog' => $catalog->forOrderForm(),
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $order = $this->orders->create(
            $request->user(),
            $data['customer_name'] ?? null,
            $data['items'],
            PaymentMethod::from($data['payment_method']),
        );

        // RF-07: al confirmar se muestran los dos tickets (cliente y cocina) listos para imprimir.
        return redirect()
            ->route('admin.orders.ticket', ['order' => $order, 'imprimir' => config('pizzeria.auto_print') ? 1 : null])
            ->with('ok', "Orden {$order->number} enviada a cocina.");
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'user']);

        return view('admin.orders.show', ['order' => $order]);
    }

    /** Ticket de 80 mm listo para imprimir. */
    public function ticket(Order $order): View
    {
        $order->load('items');

        return view('admin.orders.ticket', ['order' => $order]);
    }

    /** Ordenes "listas para entregar" que merecen aviso al administrador. */
    private function watch($orders): array
    {
        return $orders->filter(fn ($o) => $o->status === OrderStatus::Terminada)
            ->map(fn ($o) => $o->number)->values()->all();
    }
}
