<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tickets {{ $order->number }}</title>
    {{-- Estilos en línea a propósito: los tickets deben imprimirse bien aunque falle el build. --}}
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9e4dc; font-family: 'Courier New', monospace; color: #000; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: center; padding: 14px; font-family: system-ui, sans-serif; }
        .toolbar .msg { width: 100%; text-align: center; font-size: 14px; font-weight: 600; color: #265933; }
        .toolbar button, .toolbar a { font: 600 14px system-ui, sans-serif; padding: 9px 16px; border-radius: 8px; border: 1px solid #bbb; background: #fff; cursor: pointer; text-decoration: none; color: #222; }
        .toolbar .primary { background: #c8321e; border-color: #c8321e; color: #fff; }
        .sheets { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; align-items: flex-start; padding: 0 12px 28px; }
        .ticket { width: 80mm; padding: 6mm 5mm; background: #fff; font-size: 12px; line-height: 1.35; box-shadow: 0 1px 6px rgba(0,0,0,.2); }
        .center { text-align: center; }
        h1 { margin: 0; font-size: 16px; }
        h2 { margin: 0 0 4px; font-size: 13px; text-transform: uppercase; letter-spacing: .5px; }
        hr { border: 0; border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        td.r { text-align: right; white-space: nowrap; padding-left: 6px; }
        .note { font-size: 11px; padding-left: 14px; }
        .total td { font-size: 15px; font-weight: bold; padding-top: 6px; }
        .folio { font-size: 30px; font-weight: bold; text-align: center; line-height: 1.1; }
        .kitchen td { font-size: 14px; padding: 4px 0; }
        .kitchen .qty { width: 14mm; font-weight: bold; font-size: 16px; }
        .kitchen .note { font-size: 13px; font-weight: bold; padding-left: 14mm; }
        @media print {
            @page { size: 80mm auto; margin: 0; }
            body { background: #fff; }
            .toolbar { display: none; }
            .sheets { display: block; padding: 0; }
            .ticket { box-shadow: none; margin: 0; width: 80mm; }
            .ticket + .ticket { break-before: page; page-break-before: always; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        @if (session('ok'))
            <p class="msg">{{ session('ok') }}</p>
        @endif
        <button type="button" class="primary" onclick="window.print()">Imprimir los 2 tickets</button>
        <a href="{{ route('admin.orders.create') }}">Nueva orden</a>
        <a href="{{ route('admin.orders.show', $order) }}">Ver detalle</a>
    </div>

    <div class="sheets">
        {{-- Ticket 1: para el cliente (con precios) --}}
        <section class="ticket" aria-label="Ticket del cliente">
            <div class="center">
                <h1>{{ config('pizzeria.name') }}</h1>
                <div>{{ config('pizzeria.address') }}</div>
                <div>Tel. {{ config('pizzeria.phone') }}</div>
            </div>
            <hr>
            <div><strong>Orden {{ $order->number }}</strong></div>
            @if ($order->customer_name)
                <div>Cliente: {{ $order->customer_name }}</div>
            @endif
            @if ($order->customer_phone)
                <div>Tel. {{ $order->customer_phone }}</div>
            @endif
            @if ($order->isWeb())
                <div>Pedido web · para recoger</div>
            @endif
            <div>{{ $order->created_at->format('d/m/Y H:i') }}</div>
            <hr>
            <table>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->quantity }} x {{ $item->product_name }}@if ($item->size_name !== 'Único') ({{ $item->size_name }})@endif</td>
                        <td class="r">{{ $item->subtotal_label }}</td>
                    </tr>
                    @if ($item->notes)
                        <tr><td colspan="2" class="note">* {{ $item->notes }}</td></tr>
                    @endif
                @endforeach
                <tr class="total"><td>TOTAL</td><td class="r">{{ $order->total_label }}</td></tr>
            </table>
            <div>Pago: {{ $order->payment_method->label() }}</div>
            <hr>
            <div class="center">{{ config('pizzeria.ticket_footer') }}</div>
        </section>

        {{-- Ticket 2: comanda para la cocina (sin precios) --}}
        <section class="ticket kitchen" aria-label="Comanda de cocina">
            <h2 class="center">Comanda · Cocina</h2>
            <div class="folio">{{ $order->number }}</div>
            <div class="center">
                @if ($order->isWeb())WEB · @endif @if ($order->customer_name){{ $order->customer_name }} · @endif{{ $order->created_at->format('H:i') }}
            </div>
            <hr>
            <table>
                @foreach ($order->items as $item)
                    <tr>
                        <td class="qty">{{ $item->quantity }}x</td>
                        <td>{{ $item->product_name }}@if ($item->size_name !== 'Único') <strong>({{ $item->size_name }})</strong>@endif</td>
                    </tr>
                    @if ($item->notes)
                        <tr><td></td><td class="note">&gt;&gt; {{ $item->notes }}</td></tr>
                    @endif
                @endforeach
            </table>
            <hr>
            <div class="center">{{ $order->items->sum('quantity') }} pieza(s)</div>
        </section>
    </div>

    <script>
        // Abre el diálogo de impresión solo cuando se llega con ?imprimir=1 (justo después de confirmar la orden).
        if (new URLSearchParams(location.search).get('imprimir') === '1') window.print();
    </script>
</body>
</html>
