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

    // Idiomas disponibles en el panel y en el seguimiento.
    'locales' => ['es' => 'Español', 'en' => 'English'],
];
