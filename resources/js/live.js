// Tiempo "real" por polling: cada pocos segundos se le pregunta al servidor si algo cambió.
// Es más simple que los websockets y suficiente para una cocina (retraso máximo ≈ 4 s).
//
// En el HTML, el contenedor lleva:
//   data-live-url        → ruta JSON a consultar
//   data-live-every      → milisegundos entre consultas
//   data-live-signature  → huella inicial del contenido
//   data-live-watch      → JSON con los números de orden que ya conocíamos (["#0001", ...])
//   data-live-label      → texto del aviso cuando aparece uno nuevo ("Nueva orden")
// y dentro un elemento [data-live-body] cuyo contenido se reemplaza.

import { beep, toast, updateElapsed } from './ui';

export function initLive() {
    document.querySelectorAll('[data-live-url]').forEach(start);
}

function setStatus(online) {
    document.querySelectorAll('[data-live-status]').forEach((el) => {
        el.dataset.state = online ? 'on' : 'off';
        const text = el.querySelector('[data-live-text]');
        if (text) text.textContent = online ? 'En vivo' : 'Sin conexión…';
        const dot = el.querySelector('[data-live-dot]');
        if (dot) {
            dot.classList.toggle('bg-albahaca-500', online);
            dot.classList.toggle('bg-tomate-500', !online);
        }
    });
}

function start(root) {
    const url = root.dataset.liveUrl;
    const every = Number(root.dataset.liveEvery) || 4000;
    const label = root.dataset.liveLabel || 'Nueva orden';
    const body = root.querySelector('[data-live-body]');
    if (!body) return;

    let signature = root.dataset.liveSignature || '';
    let known = new Set(safeParse(root.dataset.liveWatch));

    async function tick() {
        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            // Sesión vencida: recargar manda al login.
            if (res.status === 401 || res.status === 419) {
                window.location.reload();
                return;
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            setStatus(true);

            if (data.signature !== signature) {
                signature = data.signature;
                body.innerHTML = data.html;
                updateElapsed(body);
            }

            const fresh = (data.watch || []).filter((n) => !known.has(n));
            if (fresh.length) {
                fresh.forEach((n) => toast(`${label} ${n}`, 'warn'));
                beep();
            }
            known = new Set(data.watch || []);
        } catch {
            setStatus(false);
        } finally {
            setTimeout(tick, every);
        }
    }

    setTimeout(tick, every);
}

function safeParse(text) {
    try {
        const value = JSON.parse(text || '[]');
        return Array.isArray(value) ? value : [];
    } catch {
        return [];
    }
}
