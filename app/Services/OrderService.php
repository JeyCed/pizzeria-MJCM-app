<?php

namespace App\Services;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\ProductSize;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio de las órdenes. Los controladores solo llaman a esta clase,
 * así las reglas viven en un único lugar y son fáciles de probar.
 */
class OrderService
{
    /**
     * Crea una orden. El total SIEMPRE se calcula aquí con los precios de la base de datos;
     * nunca se confía en un precio enviado por el navegador.
     *
     * @param  list<array{product_size_id:int|string, quantity:int|string, notes?:?string}>  $lines
     */
    public function create(
        ?User $user,
        ?string $customerName,
        array $lines,
        PaymentMethod $payment = PaymentMethod::Efectivo,
        OrderSource $source = OrderSource::Mostrador,
        ?string $phone = null,
    ): Order {
        $sizeIds = array_values(array_unique(array_map(fn ($l) => (int) $l['product_size_id'], $lines)));

        // Solo se pueden vender tamaños activos de productos activos.
        $sizes = ProductSize::query()
            ->with('product:id,name,active')
            ->whereIn('id', $sizeIds)
            ->where('active', true)
            ->whereHas('product', fn ($q) => $q->where('active', true))
            ->get()
            ->keyBy('id');

        $errors = [];
        foreach ($lines as $i => $line) {
            if (! $sizes->has((int) $line['product_size_id'])) {
                $errors["items.$i.product_size_id"] = 'Uno de los productos ya no está disponible. Revisa el menú.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $rows = [];
        $totalCents = 0;
        foreach ($lines as $line) {
            $size = $sizes[(int) $line['product_size_id']];
            $qty = (int) $line['quantity'];
            $unitCents = Money::toCents($size->price);
            $subtotal = $unitCents * $qty;
            $totalCents += $subtotal;

            $notes = isset($line['notes']) ? trim((string) $line['notes']) : '';

            $rows[] = [
                'product_id' => $size->product_id,
                'product_size_id' => $size->id,
                'product_name' => $size->product->name,
                'size_name' => $size->name,
                'unit_price' => Money::fromCents($unitCents),
                'quantity' => $qty,
                'notes' => $notes === '' ? null : $notes,
                'subtotal' => Money::fromCents($subtotal),
            ];
        }

        $customerName = trim((string) $customerName);
        $phone = trim((string) $phone);

        return DB::transaction(function () use ($user, $customerName, $phone, $payment, $source, $rows, $totalCents) {
            $order = Order::create([
                'user_id' => $user?->id,
                'source' => $source,
                'customer_name' => $customerName === '' ? null : $customerName,
                'customer_phone' => $phone === '' ? null : $phone,
                'payment_method' => $payment,
                'status' => OrderStatus::Pendiente,
                'total' => Money::fromCents($totalCents),
            ]);

            $order->items()->createMany($rows);

            return $order->load('items');
        });
    }

    /**
     * Mueve una orden a un nuevo estado validando el flujo y el rol del usuario.
     *
     * @throws \DomainException con un mensaje listo para mostrar al usuario.
     */
    public function advance(Order $order, OrderStatus $to, User $user): Order
    {
        $from = $to->previous();

        if ($from === null) {
            throw new \DomainException('Esa transición no existe.');
        }

        if (! in_array($user->role, $to->rolesAllowedToEnter(), true)) {
            throw new \DomainException('Tu rol no puede realizar este cambio de estado.');
        }

        $changes = ['status' => $to->value];
        $changes[match ($to) {
            OrderStatus::EnPreparacion => 'started_at',
            OrderStatus::Terminada => 'finished_at',
            OrderStatus::Entregada => 'delivered_at',
        }] = now();
        $changes['updated_at'] = now();

        // UPDATE atómico: solo cambia si la orden SIGUE en el estado esperado.
        // Si dos personas tocan el botón al mismo tiempo, solo una gana.
        $updated = Order::query()
            ->whereKey($order->id)
            ->where('status', $from->value)
            ->update($changes);

        if ($updated === 0) {
            throw new \DomainException('La orden ya cambió de estado. Se actualizó la pantalla.');
        }

        return $order->refresh();
    }

    /**
     * Órdenes en curso (no entregadas), las más antiguas primero.
     *
     * @return Collection<int, Order>
     */
    public function active(): Collection
    {
        return Order::query()
            ->active()
            ->with('items')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Huella de un conjunto de órdenes. Si cambia, la pantalla se vuelve a dibujar.
     */
    public static function signature(iterable $orders): string
    {
        $parts = [];
        foreach ($orders as $order) {
            $status = $order->status instanceof OrderStatus ? $order->status->value : (string) $order->status;
            $parts[] = $order->id.':'.$status;
        }

        return md5(implode('|', $parts));
    }
}
