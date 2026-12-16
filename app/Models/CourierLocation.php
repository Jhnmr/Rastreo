<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Un punto del celular del transportista mientras reparte. Se borran pasados los días configurados. */
#[Fillable(['user_id', 'latitude', 'longitude', 'accuracy', 'recorded_at'])]
class CourierLocation extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'accuracy' => 'integer', 'recorded_at' => 'datetime'];
    }
}
