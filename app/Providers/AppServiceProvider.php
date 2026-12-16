<?php

namespace App\Providers;

use App\Models\User;
use App\Services\LocationService;
use App\Support\Settings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('manage-shipments', fn (User $user) => $user->managesShipments());
        Gate::define('deliver', fn (User $user) => $user->isCourier());

        View::share('settings', $this->app->make(Settings::class));

        // El celular del transportista comparte su ubicación solo mientras tiene paquetes en la calle.
        View::composer('layouts.panel', function ($view) {
            $user = auth()->user();
            $locations = $this->app->make(LocationService::class);
            $share = $user instanceof User && $locations->shouldTrack($user);
            $view->with('shareLocation', $share)->with('locationInterval', $share ? $locations->interval() : null);
        });
    }
}
