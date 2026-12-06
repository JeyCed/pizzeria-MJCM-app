<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsersAndSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_user_with_role_and_hashed_password(): void
    {
        $this->artisan('pizzeria:usuario', [
            'email' => 'Nuevo@Pizzeria.test', 'rol' => 'admin', '--nombre' => 'Nuevo', '--password' => 'clave-segura-1',
        ])->assertSuccessful();

        $user = User::where('email', 'nuevo@pizzeria.test')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertSame('Nuevo', $user->name);
        $this->assertNotSame('clave-segura-1', $user->password);
        $this->assertTrue(Hash::check('clave-segura-1', $user->password));
    }

    public function test_command_updates_an_existing_user_instead_of_duplicating(): void
    {
        $args = ['email' => 'dup@pizzeria.test', '--password' => 'clave-segura-1'];

        $this->artisan('pizzeria:usuario', $args + ['rol' => 'cocinero'])->assertSuccessful();
        $this->artisan('pizzeria:usuario', $args + ['rol' => 'admin'])->assertSuccessful();

        $this->assertSame(1, User::where('email', 'dup@pizzeria.test')->count());
        $this->assertSame('admin', User::where('email', 'dup@pizzeria.test')->value('role'));
    }

    public function test_command_rejects_invalid_role_email_and_short_password(): void
    {
        $this->artisan('pizzeria:usuario', ['email' => 'a@b.test', 'rol' => 'jefe', '--password' => 'clave-segura-1'])->assertFailed();
        $this->artisan('pizzeria:usuario', ['email' => 'no-es-correo', 'rol' => 'admin', '--password' => 'clave-segura-1'])->assertFailed();
        $this->artisan('pizzeria:usuario', ['email' => 'a@b.test', 'rol' => 'admin', '--password' => 'corta'])->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_seeders_create_working_demo_users_and_a_menu_with_sizes(): void
    {
        $this->seed();

        $this->post(route('login.store'), ['email' => 'admin@pizzeria.test', 'password' => config('pizzeria.seed_password')])
            ->assertRedirect(route('admin.orders.index'));
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'cocina@pizzeria.test', 'password' => config('pizzeria.seed_password')])
            ->assertRedirect(route('kitchen.board'));

        $pizza = Product::with('sizes')->where('name', 'Pepperoni')->firstOrFail();
        $this->assertSame(['Chica', 'Mediana', 'Grande'], $pizza->sizes->pluck('name')->all());
        $this->assertSame(['119.00', '159.00', '209.00'], $pizza->sizes->pluck('price')->all());
        $this->assertGreaterThanOrEqual(15, Product::count());
    }

    public function test_seeding_twice_does_not_duplicate_anything(): void
    {
        $this->seed();
        $products = Product::count();
        $users = User::count();

        $this->seed();

        $this->assertSame($products, Product::count());
        $this->assertSame($users, User::count());
    }
}
