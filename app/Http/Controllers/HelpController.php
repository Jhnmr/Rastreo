<?php

namespace App\Http\Controllers;

use App\Models\HelpArticle;
use App\Services\ClaimService;
use Illuminate\Contracts\View\View;

/** Ayuda: la guía del cliente (pública) y las guías del equipo (en el panel), con sus preguntas frecuentes. */
class HelpController extends Controller
{
    public function customer(ClaimService $claims): View
    {
        return view('help.customer', [
            'articles' => $this->articles('customer'),
            'windowDays' => $claims->windowDays(),
        ]);
    }

    public function staff(): View
    {
        return view('help.staff', ['articles' => $this->articles('staff')]);
    }

    private function articles(string $audience)
    {
        return HelpArticle::query()->where('audience', $audience)->where('published', true)->orderBy('position')->orderBy('id')->get();
    }
}
