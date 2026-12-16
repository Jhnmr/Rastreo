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
