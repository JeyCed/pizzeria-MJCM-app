import '@fontsource-variable/inter';
import '@fontsource-variable/fraunces';

import Alpine from 'alpinejs';

import { initLive } from './live';
import { orderForm } from './order-form';
import { registerSite } from './site';
import { setSoundEnabled, soundEnabled, unlockAudio, updateElapsed } from './ui';

window.Alpine = Alpine;
Alpine.data('orderForm', orderForm);
registerSite(Alpine);

// Editor de tamaños y precios del formulario de producto.
let nextKey = 0;
const newKey = () => ++nextKey; // contador simple: crypto.randomUUID no existe en http:// por IP de la red local

Alpine.data('sizesEditor', (initial = []) => ({
    rows: initial.length ? initial.map((r) => ({ ...r, key: newKey() })) : [],

    init() {
        if (this.rows.length === 0) this.addRow('Único');
    },

    addRow(name = '', price = '') {
        this.rows.push({ id: '', name, price, active: true, key: newKey() });
    },

    usePizzaSizes() {
        // Quita la fila de ejemplo vacía y agrega los tres tamaños de pizza que falten.
        this.rows = this.rows.filter((r) => !(r.price === '' && ['', 'único'].includes(r.name.trim().toLowerCase())));
        const have = this.rows.map((r) => r.name.trim().toLowerCase());
        ['Chica', 'Mediana', 'Grande'].forEach((name) => {
            if (!have.includes(name.toLowerCase())) this.addRow(name);
        });
    },

    removeRow(row) {
        this.rows = this.rows.filter((r) => r !== row);
    },
}));

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    // El audio solo se puede activar después de un gesto del usuario.
    document.addEventListener('pointerdown', unlockAudio, { once: true });

    // Interruptor de sonido (tablero de cocina y órdenes del administrador).
    document.querySelectorAll('[data-sound-toggle]').forEach((button) => {
        const paint = () => {
            const on = soundEnabled();
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            const text = button.querySelector('[data-sound-label]');
            if (text) text.textContent = on ? 'Sonido activado' : 'Sonido silenciado';
        };
        button.addEventListener('click', () => {
            setSoundEnabled(!soundEnabled());
            unlockAudio();
            paint();
        });
        paint();
    });

    initLive();

    updateElapsed();
    setInterval(() => updateElapsed(), 15000);
});
