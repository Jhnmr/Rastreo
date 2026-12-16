<?php

namespace App\Console\Commands;

use App\Services\LocationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rastreo:prune-locations')]
#[Description('Borra los recorridos de los transportistas más viejos que los días configurados')]
class PruneLocations extends Command
{
    public function handle(LocationService $locations): int
    {
        $this->info($locations->prune().' puntos borrados.');

        return self::SUCCESS;
    }
}
