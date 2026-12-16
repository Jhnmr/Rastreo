<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CourierCompliance;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Equipo: administradores, despachadores y transportistas. La contraseña inicial la genera
 * el sistema y se muestra una sola vez para entregársela a la persona.
 */
class UserController extends Controller
{
    public function index(CourierCompliance $compliance): View
    {
        $users = User::query()
            ->with(['courierProfile', 'documents', 'zones:id,name,color'])
            ->withCount(['shipments as open_count' => fn ($query) => $query->whereIn('status', Shipment::OPEN_FOR_COURIER)])
            ->orderByDesc('active')->orderBy('role')->orderBy('name')->get();

        return view('panel.users.index', [
            'users' => $users,
            'documentStatus' => $users->filter->isCourier()->mapWithKeys(fn (User $user) => [$user->id => $compliance->check($user)['status']]),
        ]);
    }

    public function create(): View
    {
        return view('panel.users.form', ['user' => new User(['role' => User::ROLE_COURIER, 'active' => true])]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $password = Str::password(14, symbols: false);
        $user = User::query()->create($data + ['password' => $password, 'active' => true]);
        $logger->log('user.created', "Persona {$user->name} ({$user->roleLabel()}) agregada", $user);

        return to_route('panel.users.edit', $user)->with('password', $password);
    }

    public function edit(User $user): View
    {
        return view('panel.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate($this->rules($user) + ['active' => ['nullable', 'boolean']]);
        $data['active'] = $request->boolean('active');

        // Nadie se quita a sí mismo el acceso de administrador por error.
        if ($user->is($request->user()) && ($data['role'] !== User::ROLE_ADMIN || ! $data['active'])) {
            return back()->withInput()->withErrors(['role' => __('No puedes quitarte tu propio acceso de administrador.')]);
        }
        if ($user->isCourier() && ($data['role'] !== User::ROLE_COURIER || ! $data['active'])
            && $user->shipments()->whereIn('status', ['on_the_way', 'failed'])->exists()) {
            return back()->withInput()->withErrors(['active' => __('Tiene paquetes en la calle. Reasígnalos antes de quitarle el rol o desactivarlo.')]);
        }

        $user->update($data);
        $logger->log('user.updated', "Persona {$user->name} actualizada", $user);

        return to_route('panel.users.index')->with('status', __('Cambios guardados.'));
    }

    public function resetPassword(User $user, ActivityLogger $logger): RedirectResponse
    {
        $password = Str::password(14, symbols: false);
        $user->update(['password' => $password]);
        $logger->log('user.password_reset', "Contraseña nueva para {$user->name}", $user);

        return to_route('panel.users.edit', $user)->with('password', $password);
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'locale' => ['nullable', Rule::in(array_keys((array) config('rastreo.locales')))],
        ];
    }
}
