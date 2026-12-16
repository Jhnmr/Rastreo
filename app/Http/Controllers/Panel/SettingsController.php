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
            'assignment_mode' => $settings->get('assignment.mode'),
            'require_documents' => (bool) $settings->get('assignment.require_documents'),
            'warn_days' => $settings->get('couriers.warn_days'),
            'location_interval' => $settings->get('locations.interval'),
            'location_keep_days' => $settings->get('locations.keep_days'),
            'pay_currency' => $settings->get('pay.currency'),
            'per_delivery' => $settings->get('pay.per_delivery'),
            'per_failed' => $settings->get('pay.per_failed'),
            'per_km' => $settings->get('pay.per_km'),
            'size_medium' => $settings->get('pay.size_bonus.medium'),
            'size_large' => $settings->get('pay.size_bonus.large'),
            'claim_window' => $settings->get('claims.window_days'),
            'claim_auto_max' => $settings->get('claims.auto_approve_max'),
            'claim_auto_returns' => (bool) $settings->get('claims.auto_returns'),
            'warehouse_address' => $settings->get('claims.warehouse_address'),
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
            'assignment_mode' => ['required', Rule::in(['manual', 'auto'])],
            'require_documents' => ['nullable', 'boolean'],
            'warn_days' => ['required', 'integer', 'between:0,120'],
            'location_interval' => ['required', 'integer', 'between:30,300'],
            'location_keep_days' => ['required', 'integer', 'between:1,365'],
            'pay_currency' => ['required', 'string', 'size:3', 'alpha'],
            'per_delivery' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'per_failed' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'per_km' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'size_medium' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'size_large' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'claim_window' => ['required', 'integer', 'between:1,90'],
            'claim_auto_max' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'claim_auto_returns' => ['nullable', 'boolean'],
            'warehouse_address' => ['nullable', 'string', 'max:255'],
        ]);

        $settings->setMany([
            'name' => $data['name'],
            'whatsapp' => $data['whatsapp'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'delivery.photo_required' => $data['photo_required'],
            'delivery.signature_required' => $data['signature_required'],
            'delivery.max_attempts' => (int) $data['max_attempts'],
            'assignment.mode' => $data['assignment_mode'],
            'assignment.require_documents' => $request->boolean('require_documents'),
            'couriers.warn_days' => (int) $data['warn_days'],
            'locations.interval' => (int) $data['location_interval'],
            'locations.keep_days' => (int) $data['location_keep_days'],
            'pay.currency' => strtoupper($data['pay_currency']),
            'pay.per_delivery' => (float) $data['per_delivery'],
            'pay.per_failed' => (float) $data['per_failed'],
            'pay.per_km' => (float) $data['per_km'],
            'pay.size_bonus.medium' => (float) $data['size_medium'],
            'pay.size_bonus.large' => (float) $data['size_large'],
            'claims.window_days' => (int) $data['claim_window'],
            'claims.auto_approve_max' => (float) $data['claim_auto_max'],
            'claims.auto_returns' => $request->boolean('claim_auto_returns'),
            'claims.warehouse_address' => $data['warehouse_address'] ?? null,
        ]);
        $logger->log('settings.updated', 'Ajustes actualizados');

        return to_route('panel.settings.edit')->with('status', __('Cambios guardados.'));
    }
}
