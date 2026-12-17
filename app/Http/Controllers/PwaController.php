<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * App instalable (PWA) para el personal: el transportista la agrega a la pantalla de inicio y abre "Mi ruta"
 * como una app. El service worker solo guarda archivos estáticos y una página sin conexión; nunca páginas con
 * datos de clientes.
 */
class PwaController extends Controller
{
    public function manifest(Settings $settings): JsonResponse
    {
        $name = (string) $settings->get('name');

        return response()->json([
            'name' => $name,
            'short_name' => mb_substr($name, 0, 12),
            'description' => __('Entregas, rutas y seguimiento de envíos'),
            'lang' => app()->getLocale(),
            'start_url' => route('panel.home', absolute: false),
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f8f9fa',
            'theme_color' => '#0f766e',
            'icons' => [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    public function offline(): Response
    {
        return response()->view('pwa.offline');
    }
}
