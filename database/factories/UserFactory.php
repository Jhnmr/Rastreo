<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            // Solo para pruebas: cada usuario de fábrica recibe una contraseña aleatoria.
            'password' => static::$password ??= Hash::make(Str::random(24)),
            'remember_token' => Str::random(10),
            'role' => User::ROLE_COURIER,
            'active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => User::ROLE_ADMIN]);
    }

    public function dispatcher(): static
    {
        return $this->state(['role' => User::ROLE_DISPATCHER]);
    }

    public function courier(): static
    {
        return $this->state(['role' => User::ROLE_COURIER]);
    }
}
