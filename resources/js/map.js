// Mapa del panel (Mapa y rutas): OpenStreetMap con Leaflet, sin claves ni costo.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const element = document.getElementById('dispatch-map');
if (element) {
    const data = JSON.parse(element.dataset.map);
    const map = L.map(element, { scrollWheelZoom: false }).setView(data.center, data.zoom);
    L.tileLayer(data.tiles, { maxZoom: 19, attribution: data.attribution }).addTo(map);

    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const bounds = [];

    if (data.trail.length > 1) {
        L.polyline(data.trail, { color: '#6f42c1', weight: 4, opacity: 0.7 }).addTo(map);
        bounds.push(...data.trail);
    }

    data.stops.forEach((stop) => {
        const color = stop.outcome === 'delivered' ? '#198754' : '#dc3545';
        const link = stop.url ? `<br><a href="${escape(stop.url)}">${escape(stop.code)}</a>` : '';
        L.circleMarker([stop.lat, stop.lng], { radius: 7, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 })
            .bindPopup(`<strong>${escape(stop.label)}</strong> · ${escape(stop.time)}<br>${escape(stop.customer)}${link}`)
            .addTo(map);
        bounds.push([stop.lat, stop.lng]);
    });

    data.couriers.forEach((courier) => {
        // Más de 30 minutos sin noticias: el punto se ve gris.
        const stale = courier.minutes > 30;
        const marker = L.marker([courier.lat, courier.lng], {
            icon: L.divIcon({
                className: '',
                html: `<div class="courier-pin${stale ? ' is-stale' : ''}">${escape(courier.name.trim().charAt(0).toUpperCase())}</div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16],
            }),
            title: courier.name,
        }).bindPopup(`<strong>${escape(courier.name)}</strong><br>${escape(courier.ago)}`);
        marker.addTo(map);
        if (courier.accuracy && courier.accuracy < 500) {
            L.circle([courier.lat, courier.lng], { radius: courier.accuracy, color: '#0d6efd', weight: 1, fillOpacity: 0.08 }).addTo(map);
        }
        bounds.push([courier.lat, courier.lng]);
    });

    if (bounds.length === 1) map.setView(bounds[0], 15);
    else if (bounds.length > 1) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 16 });
}
