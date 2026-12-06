// Componente Alpine de la pantalla "Nueva orden": menú a la izquierda, carrito a la derecha.
// El total que se ve aquí es solo informativo; el servidor lo recalcula con los precios reales.

export function orderForm(catalog, oldItems = [], oldCustomer = '', oldPayment = '', options = {}) {
    const max = options.max ?? 50;
    const noteMax = options.noteMax ?? 120;
    const currency = options.currency ?? 'MXN';
    const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency });

    // Índice rápido: id de tamaño → { product, size }
    const index = new Map();
    catalog.forEach((category) => {
        category.products.forEach((product) => {
            product.sizes.forEach((size) => index.set(size.id, { product, size }));
        });
    });

    return {
        catalog,
        max,
        noteMax,
        categoryId: catalog[0]?.id ?? null,
        search: '',
        customer: oldCustomer,
        payment: oldPayment || '',
        cart: [],
        submitting: false,

        init() {
            // Si el servidor rechazó el formulario, reconstruimos el carrito con lo que había.
            (oldItems || []).forEach((row) => {
                const found = index.get(Number(row.product_size_id));
                if (!found) return;
                this.cart.push({
                    sizeId: found.size.id,
                    productName: found.product.name,
                    sizeName: found.size.name,
                    priceCents: found.size.price_cents,
                    qty: Math.min(max, Math.max(1, Number(row.quantity) || 1)),
                    notes: row.notes || '',
                });
            });
        },

        money(cents) {
            return money.format(cents / 100);
        },

        // Productos visibles: de la categoría elegida, o de todas si hay texto de búsqueda.
        get visibleProducts() {
            const term = this.search.trim().toLowerCase();
            if (term) {
                return this.catalog
                    .flatMap((c) => c.products)
                    .filter((p) => p.name.toLowerCase().includes(term));
            }
            return this.catalog.find((c) => c.id === this.categoryId)?.products ?? [];
        },

        add(product, size) {
            const line = this.cart.find((l) => l.sizeId === size.id);
            if (line) {
                this.setQty(line, line.qty + 1);
                return;
            }
            this.cart.push({
                sizeId: size.id,
                productName: product.name,
                sizeName: size.name,
                priceCents: size.price_cents,
                qty: 1,
                notes: '',
            });
        },

        setQty(line, value) {
            const qty = Math.floor(Number(value));
            line.qty = Number.isFinite(qty) ? Math.min(max, Math.max(1, qty)) : 1;
        },

        remove(line) {
            this.cart = this.cart.filter((l) => l !== line);
        },

        qtyInCart(sizeId) {
            return this.cart.find((l) => l.sizeId === sizeId)?.qty ?? 0;
        },

        get pieces() {
            return this.cart.reduce((sum, l) => sum + l.qty, 0);
        },

        get totalCents() {
            return this.cart.reduce((sum, l) => sum + l.priceCents * l.qty, 0);
        },

        get canSubmit() {
            // El nombre es opcional; la forma de pago es obligatoria (RF-06).
            return this.cart.length > 0 && this.payment !== '' && !this.submitting;
        },

        trimNote(line) {
            if (line.notes.length > noteMax) line.notes = line.notes.slice(0, noteMax);
        },
    };
}
