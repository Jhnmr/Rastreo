<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Idioma del panel según la persona; el seguimiento usa el idioma del envío (ver TrackingController). */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale;
        if ($locale && array_key_exists($locale, (array) config('rastreo.locales'))) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
