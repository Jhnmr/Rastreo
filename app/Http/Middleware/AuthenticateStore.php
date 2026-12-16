<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API: la tienda se identifica con su token ("Authorization: Bearer rst_..."). */
class AuthenticateStore
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = Store::findByToken((string) $request->bearerToken());
        if ($store === null) {
            return response()->json(['message' => 'Token inválido o tienda desactivada.'], 401);
        }

        if ($store->last_used_at === null || $store->last_used_at->lt(now()->subMinutes(5))) {
            $store->forceFill(['last_used_at' => now()])->saveQuietly();
        }
        $request->attributes->set('store', $store);

        return $next($request);
    }
}
