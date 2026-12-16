<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('rastreo:create-admin {email : Correo del administrador} {--name=Administrador : Nombre}')]
#[Description('Crea el primer administrador con una contraseña aleatoria que se muestra una sola vez')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'unique:users,email']]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);
        User::query()->create([
            'name' => (string) $this->option('name'),
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_ADMIN,
            'active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("Administrador creado: {$email}");
        $this->line("Contraseña (guárdala, no se vuelve a mostrar): {$password}");

        return self::SUCCESS;
    }
}
