<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CrearUsuario extends Command
{
    protected $signature = 'pizzeria:usuario
                            {email : Correo con el que iniciará sesión}
                            {rol : admin o cocinero}
                            {--nombre= : Nombre para mostrar}
                            {--password= : Contraseña (si no se da, se pide en pantalla)}';

    protected $description = 'Crea (o actualiza) un usuario del sistema con su rol';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $rol = (string) $this->argument('rol');

        if (! in_array($rol, Role::values(), true)) {
            $this->error('El rol debe ser: '.implode(' o ', Role::values()).'.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Contraseña (mínimo 8 caracteres)');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email'], 'password' => ['required', 'string', 'min:8']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $existed = $user->exists;

        // forceFill: "role" no está en $fillable a propósito (nadie debe poder asignárselo por un formulario).
        $user->forceFill([
            'name' => $this->option('nombre') ?: ($user->name ?: ucfirst($rol)),
            'password' => Hash::make($password),
            'role' => $rol,
        ])->save();

        $this->info(($existed ? 'Usuario actualizado' : 'Usuario creado')." ({$rol}): {$email}");

        return self::SUCCESS;
    }
}
