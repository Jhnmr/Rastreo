import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Formularios que piden confirmación antes de enviarse (p. ej. cancelar un envío).
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

// Copiar al portapapeles (token de la tienda, enlace de seguimiento).
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            const original = button.textContent;
            button.textContent = button.dataset.copied || '✓';
            setTimeout(() => { button.textContent = original; }, 1500);
        } catch { /* el navegador no lo permite: se puede copiar a mano */ }
    });
});

// ---------------------------------------------------------------------------
// Entregas: firma con el dedo y ubicación del celular al confirmar.
// ---------------------------------------------------------------------------
document.querySelectorAll('[data-signature]').forEach((box) => {
    const canvas = box.querySelector('[data-signature-pad]');
    const input = box.querySelector('[data-signature-input]');
    const error = box.querySelector('[data-signature-error]');
    const context = canvas.getContext('2d');
    let drawing = false;
    let signed = false;

    const resize = () => {
        const ratio = window.devicePixelRatio || 1;
        const { width, height } = canvas.getBoundingClientRect();
        if (width === 0) return;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.lineWidth = 2.5;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = '#111';
        signed = false;
        input.value = '';
    };
    const point = (event) => {
        const rect = canvas.getBoundingClientRect();
        return [event.clientX - rect.left, event.clientY - rect.top];
    };

    canvas.addEventListener('pointerdown', (event) => {
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        context.beginPath();
        context.moveTo(...point(event));
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!drawing) return;
        context.lineTo(...point(event));
        context.stroke();
        signed = true;
    });
    const stop = () => {
        if (!drawing) return;
        drawing = false;
        if (signed) {
            input.value = canvas.toDataURL('image/png');
            if (error) error.hidden = true;
        }
    };
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);
    box.querySelector('[data-signature-clear]')?.addEventListener('click', () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        signed = false;
        input.value = '';
    });

    // El recuadro puede estar dentro de un <details> cerrado: se mide cuando se abre.
    resize();
    box.closest('details')?.addEventListener('toggle', resize);
    window.addEventListener('resize', () => { if (!signed) resize(); });

    input.form?.addEventListener('submit', (event) => {
        if (input.hasAttribute('data-required') && !input.value) {
            event.preventDefault();
            if (error) error.hidden = false;
            canvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});

// Al confirmar se guarda dónde estaba el celular (si el transportista lo permite).
// Si no hay permiso o tarda, el formulario se envía igual.
document.querySelectorAll('form[data-geolocate]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented || form.dataset.located || !('geolocation' in navigator)) return;
        event.preventDefault();
        const send = () => {
            if (form.dataset.located) return;
            form.dataset.located = '1';
            form.requestSubmit();
        };
        const timer = setTimeout(send, 6000);
        navigator.geolocation.getCurrentPosition((position) => {
            clearTimeout(timer);
            form.querySelector('[data-latitude]').value = position.coords.latitude.toFixed(7);
            form.querySelector('[data-longitude]').value = position.coords.longitude.toFixed(7);
            send();
        }, () => { clearTimeout(timer); send(); }, { enableHighAccuracy: true, timeout: 5000, maximumAge: 60000 });
    });
});

// ---------------------------------------------------------------------------
// Ubicación del transportista: mientras tiene paquetes en la calle y esta pantalla
// está abierta, manda su posición cada pocos segundos. Se puede pausar.
// ---------------------------------------------------------------------------
const ping = document.querySelector('[data-location-ping]');
if (ping && 'geolocation' in navigator) {
    const text = ping.querySelector('[data-location-text]');
    const toggle = ping.querySelector('[data-location-toggle]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const interval = Math.max(30, Number(ping.dataset.interval) || 45) * 1000;
    const pausedKey = 'rastreo.location.paused';
    let watchId = null;
    let last = null;
    let lastSent = 0;
    let timer = null;

    const send = async () => {
        if (!last || Date.now() - lastSent < interval - 5000) return;
        lastSent = Date.now();
        try {
            const response = await fetch(ping.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ latitude: last.latitude, longitude: last.longitude, accuracy: last.accuracy }),
                credentials: 'same-origin',
            });
            if (response.ok && (await response.json()).tracking === false) stop();
        } catch { /* sin señal: se intenta en el próximo turno */ }
    };
    const start = () => {
        ping.hidden = false;
        text.textContent = ping.dataset.on;
        toggle.textContent = toggle.dataset.pause;
        watchId = navigator.geolocation.watchPosition((position) => {
            last = position.coords;
            send();
        }, (error) => {
            if (error.code === error.PERMISSION_DENIED) text.textContent = ping.dataset.denied;
        }, { enableHighAccuracy: true, maximumAge: 20000, timeout: 30000 });
        timer = setInterval(send, interval);
    };
    const stop = () => {
        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        clearInterval(timer);
        watchId = null;
        text.textContent = ping.dataset.off;
        toggle.textContent = toggle.dataset.resume;
    };
    toggle.addEventListener('click', () => {
        if (watchId === null) {
            localStorage.removeItem(pausedKey);
            start();
        } else {
            localStorage.setItem(pausedKey, '1');
            stop();
        }
    });
    if (localStorage.getItem(pausedKey)) stop(); else start();
}

// Envíos: marcar varios y asignarlos de una vez.
const bulk = document.querySelector('[data-bulk]');
if (bulk) {
    const items = () => [...document.querySelectorAll('[data-bulk-item]')];
    const all = document.querySelector('[data-bulk-all]');
    const count = bulk.querySelector('[data-bulk-count]');
    const submit = bulk.querySelector('[data-bulk-submit]');
    const refresh = () => {
        const marked = items().filter((item) => item.checked).length;
        count.textContent = count.dataset.template.replace(':count', marked);
        submit.disabled = marked === 0;
        if (all) all.checked = marked > 0 && marked === items().length;
    };
    items().forEach((item) => item.addEventListener('change', refresh));
    all?.addEventListener('change', () => { items().forEach((item) => { item.checked = all.checked; }); refresh(); });
    refresh();
}

// Reclamo: una devolución no necesita elegir qué se quiere (siempre es recogerla).
const claimForm = document.querySelector('[data-claim-form]');
if (claimForm) {
    const type = claimForm.querySelector('[name=type]');
    const request = claimForm.querySelector('[data-claim-request]');
    const refresh = () => { request.hidden = type.value === 'return_request'; };
    type.addEventListener('change', refresh);
    refresh();
}
