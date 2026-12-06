// Página pública: carrito, carrusel y seguimiento del pedido. Solo Alpine, sin más dependencias.

const CART_KEY = 'pizzeria.cart.v1';
const MAX_QTY = () => Number(window.PIZZERIA?.maxQuantity ?? 50);

const money = (cents) =>
    new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format((Number(cents) || 0) / 100);

function readCart() {
    try {
        const data = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
        if (!Array.isArray(data)) return [];

        return data
            .filter((i) => i && Number.isInteger(i.id) && Number.isInteger(i.price_cents) && Number.isInteger(i.qty) && i.qty > 0)
            .map((i) => ({ id: i.id, name: String(i.name ?? ''), size: String(i.size ?? ''), price_cents: i.price_cents, qty: Math.min(i.qty, MAX_QTY()) }));
    } catch {
        return []; // almacenamiento bloqueado o dato dañado: se empieza con el carrito vacío
    }
}

function writeCart(items) {
    try {
        localStorage.setItem(CART_KEY, JSON.stringify(items));
    } catch {
        // Sin almacenamiento el carrito funciona igual mientras no se recargue la página.
    }
}

export function registerSite(Alpine) {
    // ── Carrito (compartido por el ícono del encabezado, las tarjetas y el panel lateral) ──
    Alpine.store('cart', {
        items: [],
        open: false,
        bump: 0,

        init() {
            this.items = readCart();
        },

        get count() {
            return this.items.reduce((sum, i) => sum + i.qty, 0);
        },

        get totalCents() {
            return this.items.reduce((sum, i) => sum + i.price_cents * i.qty, 0);
        },

        money,

        add(item) {
            const found = this.items.find((i) => i.id === item.id);
            if (found) {
                found.qty = Math.min(found.qty + 1, MAX_QTY());
            } else {
                this.items.push({ id: item.id, name: item.name, size: item.size, price_cents: item.price_cents, qty: 1 });
            }
            this.bump++;
            this.save();
        },

        setQty(id, qty) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            if (qty < 1) return this.remove(id);
            item.qty = Math.min(qty, MAX_QTY());
            this.save();
        },

        remove(id) {
            this.items = this.items.filter((i) => i.id !== id);
            this.save();
        },

        clear() {
            this.items = [];
            this.save();
        },

        save() {
            writeCart(this.items);
        },
    });

    // ── Ventanas de la página (inicio de sesión) ──
    Alpine.store('ui', { login: false });

    // ── Tarjeta de producto: tamaño elegido y aviso «agregado» ──
    Alpine.data('productCard', (name, sizes) => ({
        name,
        sizes,
        index: 0,
        added: false,

        get size() {
            return this.sizes[this.index];
        },

        money,

        add() {
            Alpine.store('cart').add({ id: this.size.id, name: this.name, size: this.size.name, price_cents: this.size.price_cents });
            this.added = true;
            setTimeout(() => (this.added = false), 1400);
        },
    }));

    // ── Promoción enlazada a un producto ──
    Alpine.data('promoCard', (id, name, size, priceCents) => ({
        added: false,

        money,

        add() {
            Alpine.store('cart').add({ id, name, size, price_cents: priceCents });
            this.added = true;
            setTimeout(() => (this.added = false), 1400);
        },
    }));

    // ── Pestañas de categorías + carrusel con flechas ──
    Alpine.data('menuTabs', (first) => ({
        active: first,

        show(id) {
            this.active = id;
            this.$nextTick(() => {
                const track = this.$refs['track-' + id];
                if (track) track.scrollTo({ left: 0 });
            });
        },

        scroll(direction) {
            const track = this.$refs['track-' + this.active];
            if (!track) return;
            const step = Math.max(track.clientWidth * 0.8, 260);
            track.scrollBy({ left: direction * step, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        },
    }));

    // ── Seguimiento del pedido (consulta el estado cada 8 segundos) ──
    Alpine.data('tracker', (url, status) => ({
        status,
        timer: null,

        init() {
            this.timer = setInterval(() => this.refresh(), 8000);
        },

        async refresh() {
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!response.ok) return;
                const data = await response.json();
                this.status = data.status;
                if (data.status === 'entregada') clearInterval(this.timer);
            } catch {
                // Sin conexión por un momento: se vuelve a intentar en el siguiente ciclo.
            }
        },

        get step() {
            return ['pendiente', 'en_preparacion', 'terminada', 'entregada'].indexOf(this.status);
        },
    }));
}
