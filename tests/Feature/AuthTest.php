<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_login_page_shows_banner_logo_and_city_background(): void
    {
        config(['pizzeria.banner.group' => 'GRUPO-TEST', 'pizzeria.banner.date' => '01/12/2026']);

        $this->get(route('login'))->assertOk()
            ->assertSee('GRUPO-TEST')->assertSee('01/12/2026')
            ->assertSee('img/logo-manolo.png', false)
            ->assertSee('img/fondo-ciudad.jpg', false);
    }

    public function test_banner_can_be_turned_off(): void
    {
        config(['pizzeria.banner.enabled' => false, 'pizzeria.banner.group' => 'GRUPO-TEST']);

        $this->get(route('login'))->assertOk()->assertDontSee('GRUPO-TEST');
    }

    public function test_admin_logs_in_and_lands_on_orders(): void
    {
        $admin = $this->admin();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_cook_logs_in_and_lands_on_kitchen_board(): void
    {
        $cook = $this->cook();

        $this->post(route('login.store'), ['email' => $cook->email, 'password' => 'password'])
            ->assertRedirect(route('kitchen.board'));
    }

    public function test_panel_sends_each_role_to_its_home(): void
    {
        $this->actingAs($this->admin())->get(route('panel'))->assertRedirect(route('admin.orders.index'));
        $this->actingAs($this->cook())->get(route('panel'))->assertRedirect(route('kitchen.board'));
    }

    public function test_panel_sends_guests_to_login(): void
    {
        $this->get(route('panel'))->assertRedirect(route('login'));
    }

    public function test_login_modal_failure_reopens_the_modal_on_the_public_site(): void
    {
        $admin = $this->admin();

        $this->from(route('home'))
            ->post(route('login.store'), ['email' => $admin->email, 'password' => 'incorrecta'])
            ->assertRedirect(route('home'));

        $this->get(route('home'))->assertOk()->assertSee('Acceso para administrador y cocina');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = $this->admin();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $admin->email, 'password' => 'incorrecta'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unknown_email_is_rejected_with_same_message(): void
    {
        $this->post(route('login.store'), ['email' => 'nadie@pizzeria.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
    }

    public function test_login_requires_both_fields(): void
    {
        $this->post(route('login.store'), [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_too_many_failed_attempts_are_throttled(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'mala']);
        }

        // Aun con la contraseña correcta, el sexto intento se bloquea.
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->admin())->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_protected_pages(): void
    {
        foreach (['admin.orders.index', 'admin.products.index', 'admin.sales.index', 'kitchen.board'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_guest_json_polling_gets_401_not_a_redirect(): void
    {
        $this->getJson(route('kitchen.live'))->assertUnauthorized();
    }

    public function test_cook_cannot_open_admin_sections(): void
    {
        $this->actingAs($this->cook());

        foreach (['admin.orders.index', 'admin.orders.create', 'admin.orders.history', 'admin.products.index', 'admin.products.create', 'admin.sales.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
    }

    public function test_admin_cannot_open_kitchen_board(): void
    {
        $this->actingAs($this->admin())->get(route('kitchen.board'))->assertForbidden();
    }

    public function test_cook_cannot_create_orders_or_products(): void
    {
        $this->actingAs($this->cook());

        $this->post(route('admin.orders.store'), [])->assertForbidden();
        $this->post(route('admin.products.store'), [])->assertForbidden();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = \App\Models\User::create([
            'name' => 'Intruso', 'email' => 'intruso@pizzeria.test', 'password' => 'secreto123', 'role' => 'admin',
        ]);

        $this->assertSame('cocinero', $user->fresh()->role);
    }
}
