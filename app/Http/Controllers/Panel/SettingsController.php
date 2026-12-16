<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    /** always · cod (solo si hay que cobrar) · never (opcional). */
    public const PROOF_RULES = ['always', 'cod', 'never'];

    public function edit(Settings $settings): View
    {
        return view('panel.settings', ['values' => [
            'name' => $settings->get('name'),
            'whatsapp' => $settings->get('whatsapp'),
            'contact_email' => $settings->get('contact_email'),
            'photo_required' => $settings->get('delivery.photo_required'),
            'signature_required' => $settings->get('delivery.signature_required'),
            'max_attempts' => $settings->get('delivery.max_attempts'),
        ]]);
    }

    public function update(Request $request, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^\+?[\d\s()-]{6,}$/'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'photo_required' => ['required', Rule::in(self::PROOF_RULES)],
            'signature_required' => ['required', Rule::in(self::PROOF_RULES)],
            'max_attempts' => ['required', 'integer', 'between:1,5'],
        ]);

        $settings->setMany([
            'name' => $data['name'],
            'whatsapp' => $data['whatsapp'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'delivery.photo_required' => $data['photo_required'],
            'delivery.signature_required' => $data['signature_required'],
            'delivery.max_attempts' => (int) $data['max_attempts'],
        ]);
        $logger->log('settings.updated', 'Ajustes actualizados');

        return to_route('panel.settings.edit')->with('status', __('Cambios guardados.'));
    }
}
