<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierDocument;
use App\Models\CourierProfile;
use App\Models\User;
use App\Models\Zone;
use App\Services\CourierCompliance;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ficha del transportista (solo administradores): datos laborales, vehículo, zonas que reparte
 * y documentos con vencimiento. Los archivos van al disco privado.
 */
class CourierController extends Controller
{
    public function show(User $user, CourierCompliance $compliance): View
    {
        $this->ensureCourier($user);
        $user->load(['courierProfile', 'documents.uploader', 'zones']);

        return view('panel.couriers.show', [
            'user' => $user,
            'profile' => $user->profile(),
            'check' => $compliance->check($user),
            'documents' => $user->documents->sortBy([['type', 'asc'], fn ($a, $b) => ($b->expires_on?->timestamp ?? PHP_INT_MAX) <=> ($a->expires_on?->timestamp ?? PHP_INT_MAX)]),
            'zones' => Zone::query()->orderBy('name')->get(),
            'warnDays' => $compliance->warnDays(),
        ]);
    }

    public function update(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        $this->ensureCourier($user);
        $data = $request->validate([
            'national_id' => ['nullable', 'string', 'max:30'],
            'hired_on' => ['nullable', 'date', 'before_or_equal:today'],
            'license_category' => ['nullable', 'string', 'max:20'],
            'vehicle_type' => ['required', Rule::in(array_keys(CourierProfile::VEHICLES))],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'vehicle_description' => ['nullable', 'string', 'max:120'],
            'daily_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'zones' => ['nullable', 'array'],
            'zones.*' => ['integer', Rule::exists('zones', 'id')],
        ]);

        $profile = $user->courierProfile ?? new CourierProfile(['user_id' => $user->id]);
        $profile->fill(collect($data)->except('zones')->all());
        $profile->vehicle_plate = isset($data['vehicle_plate']) ? Str::upper($data['vehicle_plate']) : null;
        $profile->save();
        $user->zones()->sync($data['zones'] ?? []);
        $logger->log('courier.profile', "Ficha de {$user->name} actualizada", $user);

        return to_route('panel.couriers.show', $user)->with('status', __('Cambios guardados.'));
    }

    public function storeDocument(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        $this->ensureCourier($user);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(CourierDocument::TYPES))],
            'number' => ['nullable', 'string', 'max:60'],
            'expires_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $file = $request->file('file');
        $document = $user->documents()->create([
            'type' => $data['type'],
            'number' => $data['number'] ?? null,
            'expires_on' => $data['expires_on'] ?? null,
            'notes' => $data['note'] ?? null,
            'file_path' => $file?->store(CourierDocument::FOLDER.'/'.$user->id, CourierDocument::DISK),
            'file_name' => $file ? Str::limit($file->getClientOriginalName(), 150, '') : null,
            'uploaded_by' => $request->user()->id,
        ]);
        $logger->log('courier.document', "Documento {$document->typeLabel()} de {$user->name} agregado", $user);

        return to_route('panel.couriers.show', $user)->with('status', __('Documento guardado.'));
    }

    public function destroyDocument(User $user, CourierDocument $document, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($document->user_id === $user->id, 404);
        if ($document->file_path) {
            Storage::disk(CourierDocument::DISK)->delete($document->file_path);
        }
        $document->delete();
        $logger->log('courier.document_deleted', "Documento {$document->typeLabel()} de {$user->name} borrado", $user);

        return to_route('panel.couriers.show', $user)->with('status', __('Documento borrado.'));
    }

    public function file(User $user, CourierDocument $document): StreamedResponse
    {
        abort_unless($document->user_id === $user->id && $document->file_path && Storage::disk(CourierDocument::DISK)->exists($document->file_path), 404);

        return Storage::disk(CourierDocument::DISK)->response($document->file_path, $document->file_name, ['Cache-Control' => 'private, no-store']);
    }

    private function ensureCourier(User $user): void
    {
        abort_unless($user->isCourier(), 404);
    }
}
