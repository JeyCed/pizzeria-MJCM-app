<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /** Usuarios de ejemplo para desarrollo. En un entorno real crea los tuyos con `php artisan pizzeria:usuario`. */
    public function run(): void
    {
        $password = config('pizzeria.seed_password');

        $users = [
            ['admin@pizzeria.test', 'Administrador', Role::Admin],
            ['cocina@pizzeria.test', 'Cocina', Role::Cocinero],
        ];

        foreach ($users as [$email, $name, $role]) {
            User::query()->firstOrNew(['email' => $email])->forceFill([
                'name' => $name,
                'password' => Hash::make($password),
                'role' => $role->value,
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
