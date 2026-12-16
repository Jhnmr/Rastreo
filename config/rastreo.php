<?php

/*
 * Valores por defecto de Rastreo. Lo que se cambia en el panel (Ajustes) se guarda en la tabla
 * `settings` y tiene prioridad; se lee siempre con App\Support\Settings.
 */
return [
    // Nombre que ve el cliente en la página de seguimiento y en los correos.
    'name' => env('APP_NAME', 'Rastreo'),

    // Número de WhatsApp de atención (con código de país) para el botón "Preguntar por WhatsApp".
    'whatsapp' => null,

    // Correo de contacto que se muestra al cliente.
    'contact_email' => null,

    'timezone' => env('RASTREO_TIMEZONE', 'America/Managua'),

    'delivery' => [
        // Prueba de entrega al marcar "Entregado":
        // always (siempre) · cod (solo si hay que cobrar al entregar) · never (opcional).
        'photo_required' => 'always',
        'signature_required' => 'cod',
        // Intentos fallidos antes de que el paquete regrese a la bodega.
        'max_attempts' => 3,
    ],

    'couriers' => [
        // Días de anticipación para avisar que un documento va a vencer.
        'warn_days' => 30,
        // Documentos que debe tener al día cada transportista según su vehículo.
        'required_documents' => [
            'motorcycle' => ['license', 'marchamo', 'rtv', 'insurance'],
            'car' => ['license', 'marchamo', 'rtv', 'insurance'],
            'van' => ['license', 'marchamo', 'rtv', 'insurance'],
            'bicycle' => [],
            'on_foot' => [],
        ],
    ],

    'assignment' => [
        // manual: el despachador asigna cada envío · auto: se asigna solo al entrar.
        'mode' => 'manual',
        // La asignación automática salta a quien tenga documentos vencidos o faltantes.
        'require_documents' => true,
    ],

    'locations' => [
        // Cada cuántos segundos manda su ubicación el celular mientras hay paquetes en camino.
        'interval' => 45,
        // Días que se guarda el recorrido antes de borrarlo.
        'keep_days' => 30,
    ],

    // Pago al transportista. Cada movimiento guarda la tarifa del día en que se ganó.
    'pay' => [
        'currency' => 'CRC',
        // Por paquete entregado y por intento fallido (igual manejó hasta allá).
        'per_delivery' => 1500,
        'per_failed' => 500,
        // Por kilómetro recorrido, medido con la ubicación del celular al cerrar el día.
        'per_km' => 100,
        // Extra por tamaño del paquete entregado (el extra por zona se pone en cada zona).
        'size_bonus' => ['small' => 0, 'medium' => 300, 'large' => 800],
    ],

    // Mapa del panel (OpenStreetMap, gratis). Si el uso crece, se cambia por otro servidor de mapas.
    'map' => [
        'tiles' => env('RASTREO_MAP_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('RASTREO_MAP_ATTRIBUTION', '&copy; OpenStreetMap contributors'),
        // Centro inicial cuando todavía no hay puntos que mostrar.
        'center' => [(float) env('RASTREO_MAP_LAT', 9.9325), (float) env('RASTREO_MAP_LNG', -84.0796)],
        'zoom' => 12,
    ],

    // Idiomas disponibles en el panel y en el seguimiento.
    'locales' => ['es' => 'Español', 'en' => 'English'],
];
