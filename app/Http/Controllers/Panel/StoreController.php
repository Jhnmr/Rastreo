<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tiendas conectadas por la API. El token se muestra una sola vez al crearlo o renovarlo. */
class StoreController extends Controller
{
    public function index(): View
    {
        return view('panel.stores.index', ['stores' => Store::query()->withCount('shipments')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('panel.stores.form', ['store' => new Store(['active' => true, 'notify_customers' => true])]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $store = new Store($this->validated($request));
        $token = $store->issueToken();
        $logger->log('store.created', "Tienda {$store->name} conectada", $store);

        return to_route('panel.stores.edit', $store)->with('token', $token);
    }

    public function edit(Store $store): View
    {
        return view('panel.stores.form', ['store' => $store]);
    }

    public function update(Request $request, Store $store, ActivityLogger $logger): RedirectResponse
    {
        $store->update($this->validated($request));
        $logger->log('store.updated', "Tienda {$store->name} actualizada", $store);

        return to_route('panel.stores.index')->with('status', __('Cambios guardados.'));
    }

    /** Token nuevo: el anterior deja de funcionar al momento. */
    public function token(Store $store, ActivityLogger $logger): RedirectResponse
    {
        $token = $store->issueToken();
        $logger->log('store.token', "Token renovado para {$store->name}", $store);

        return to_route('panel.stores.edit', $store)->with('token', $token);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'webhook_url' => ['nullable', 'url:https,http', 'max:500'],
        ]);

        return $data + [
            'notify_customers' => $request->boolean('notify_customers'),
            'active' => $request->boolean('active'),
        ];
    }
}
