// Utilidades de interfaz: avisos (toasts) y sonido de notificación.
// Sin dependencias: solo DOM y Web Audio.

const SOUND_KEY = 'pizzeria.sound';
let audioCtx = null;

export function soundEnabled() {
    try {
        return localStorage.getItem(SOUND_KEY) !== 'off';
    } catch {
        return true;
    }
}

export function setSoundEnabled(on) {
    try {
        localStorage.setItem(SOUND_KEY, on ? 'on' : 'off');
    } catch {
        // El almacenamiento puede estar bloqueado; no pasa nada.
    }
}

// Los navegadores solo dejan sonar audio después de un clic/toque del usuario.
export function unlockAudio() {
    if (!audioCtx) {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        audioCtx = new Ctx();
    }
    if (audioCtx.state === 'suspended') audioCtx.resume();
}

export function beep() {
    if (!soundEnabled() || !audioCtx || audioCtx.state !== 'running') return;

    // Dos tonos cortos: "ding-dong".
    [880, 660].forEach((freq, i) => {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        const start = audioCtx.currentTime + i * 0.18;

        osc.type = 'sine';
        osc.frequency.value = freq;
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.25, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.3);

        osc.connect(gain).connect(audioCtx.destination);
        osc.start(start);
        osc.stop(start + 0.32);
    });
}

function container() {
    let box = document.getElementById('toast-box');
    if (!box) {
        box = document.createElement('div');
        box.id = 'toast-box';
        box.className = 'pointer-events-none fixed right-4 top-20 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2';
        box.setAttribute('role', 'status');
        box.setAttribute('aria-live', 'polite');
        document.body.appendChild(box);
    }
    return box;
}

export function toast(message, type = 'info', ms = 6000) {
    const colors = {
        info: 'bg-horno-900 text-white',
        ok: 'bg-albahaca-700 text-white',
        warn: 'bg-queso-400 text-horno-900',
        error: 'bg-tomate-700 text-white',
    };

    const el = document.createElement('div');
    el.className = `pointer-events-auto rounded-xl px-4 py-3 text-sm font-medium shadow-lg ${colors[type] ?? colors.info}`;
    el.textContent = message;
    container().appendChild(el);

    setTimeout(() => el.remove(), ms);
}

// Texto "hace 5 min" para todos los elementos con data-since="fecha ISO".
export function updateElapsed(root = document) {
    root.querySelectorAll('[data-since]').forEach((el) => {
        const then = Date.parse(el.dataset.since);
        if (Number.isNaN(then)) return;

        const minutes = Math.max(0, Math.floor((Date.now() - then) / 60000));
        el.textContent =
            minutes < 1 ? 'ahora' : minutes < 60 ? `hace ${minutes} min` : `hace ${Math.floor(minutes / 60)} h ${minutes % 60} min`;

        const lateAfter = Number(el.dataset.late);
        if (lateAfter && minutes >= lateAfter) {
            el.classList.add('font-bold', 'text-tomate-700');
        }
    });
}
