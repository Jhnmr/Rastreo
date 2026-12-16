<?php

namespace Database\Factories;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_name' => 'Ana Cliente',
            'customer_phone' => '+506 8888 1234',
            'customer_email' => fake()->unique()->safeEmail(),
            'locale' => 'es',
            'address' => 'Calle Secreta 123',
            'city' => 'Escazú',
            'region' => 'San José',
            'items' => [['name' => 'Camisa', 'quantity' => 1]],
            'status' => 'received',
        ];
    }
}
