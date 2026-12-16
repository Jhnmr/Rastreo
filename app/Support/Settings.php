<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Ajustes de Rastreo. Los valores por defecto viven en config/rastreo.php;
 * lo que se guarda en la tabla `settings` desde el panel los sobrescribe.
 */
class Settings
{
    private const CACHE_KEY = 'rastreo.settings';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $stored = $this->all();

        return array_key_exists($key, $stored) ? $stored[$key] : config('rastreo.'.$key, $default);
    }

    /** @param  array<string, mixed>  $values */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
    }

    public function set(string $key, mixed $value): void
    {
        $this->setMany([$key => $value]);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            return $this->loaded = Cache::rememberForever(self::CACHE_KEY,
                fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (QueryException) {
            // Antes de migrar la base de datos solo hay valores por defecto.
            return $this->loaded = [];
        }
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }

    public function timezone(): string
    {
        return (string) config('rastreo.timezone', 'America/Managua');
    }

    /** Hoy en la zona horaria de la empresa (el servidor trabaja en UTC). */
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone())->startOfDay();
    }

    /** Inicio del día de la empresa, en UTC, para comparar con fechas guardadas. */
    public function dayStartsAt(): CarbonImmutable
    {
        return $this->today()->utc();
    }
}
