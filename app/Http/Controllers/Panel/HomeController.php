<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** El transportista entra directo a sus entregas; el resto, a los envíos. */
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return $request->user()->isCourier() ? to_route('panel.deliveries.index') : to_route('panel.shipments.index');
    }
}
