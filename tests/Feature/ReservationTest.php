<?php

namespace Tests\Feature;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0)); // hora fija para probar «hoy»
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Marco Díaz',
            'phone' => '55 9876 5432',
            'reserved_for' => now()->addDays(3)->toDateString(),
            'reserved_time' => '19:30',
            'party_size' => 4,
            'notes' => 'Cumpleaños',
        ], $overrides);
    }

    public function test_a_guest_requests_a_reservation(): void
    {
        $this->post(route('shop.reservation'), $this->payload())
            ->assertRedirect(route('home').'#reservaciones')
            ->assertSessionHas('reserved');

        $reservation = Reservation::firstOrFail();
        $this->assertSame('Marco Díaz', $reservation->name);
        $this->assertSame('5598765432', $reservation->phone);
        $this->assertSame('19:30', $reservation->reserved_time);
        $this->assertSame(4, $reservation->party_size);
        $this->assertSame('pendiente', $reservation->status->value);
    }

    public function test_success_message_is_shown_on_the_site(): void
    {
        $this->followingRedirects()->post(route('shop.reservation'), $this->payload())
            ->assertOk()->assertSee('Recibimos tu solicitud');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->post(route('shop.reservation'), [])
            ->assertSessionHasErrors(['name', 'phone', 'reserved_for', 'reserved_time', 'party_size']);
        $this->assertSame(0, Reservation::count());
    }

    public function test_past_far_future_and_bad_values_are_rejected(): void
    {
        $this->post(route('shop.reservation'), $this->payload(['reserved_for' => now()->subDay()->toDateString()]))->assertSessionHasErrors('reserved_for');
        $this->post(route('shop.reservation'), $this->payload(['reserved_for' => now()->addDays(120)->toDateString()]))->assertSessionHasErrors('reserved_for');
        $this->post(route('shop.reservation'), $this->payload(['reserved_time' => '03:00']))->assertSessionHasErrors('reserved_time');
        $this->post(route('shop.reservation'), $this->payload(['party_size' => 0]))->assertSessionHasErrors('party_size');
        $this->post(route('shop.reservation'), $this->payload(['party_size' => config('pizzeria.reservations.max_party') + 1]))->assertSessionHasErrors('party_size');
        $this->post(route('shop.reservation'), $this->payload(['phone' => '123']))->assertSessionHasErrors('phone');
        $this->assertSame(0, Reservation::count());
    }

    public function test_same_day_needs_at_least_thirty_minutes_of_notice(): void
    {
        $this->travelTo(now()->setTime(20, 0));

        $this->post(route('shop.reservation'), $this->payload(['reserved_for' => now()->toDateString(), 'reserved_time' => '13:00']))
            ->assertSessionHasErrors('reserved_time');

        $this->post(route('shop.reservation'), $this->payload(['reserved_for' => now()->toDateString(), 'reserved_time' => '21:00']))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Reservation::count());
    }

    public function test_robots_are_rejected_by_the_trap_field(): void
    {
        $this->post(route('shop.reservation'), $this->payload(['website' => 'http://spam.test']))->assertSessionHasErrors('website');
        $this->assertSame(0, Reservation::count());
    }

    public function test_time_slots_follow_the_configuration(): void
    {
        config(['pizzeria.reservations.first' => '13:00', 'pizzeria.reservations.last' => '15:00', 'pizzeria.reservations.step' => 30]);

        $this->assertSame(['13:00', '13:30', '14:00', '14:30', '15:00'], Reservation::slots());
    }

    public function test_admin_sees_confirms_and_cancels_reservations(): void
    {
        $r = Reservation::create(['name' => 'Marco Díaz', 'phone' => '5598765432', 'reserved_for' => now()->addDay()->toDateString(), 'reserved_time' => '19:30', 'party_size' => 4]);
        $admin = $this->actingAs($this->admin());

        $admin->get(route('admin.reservations.index'))->assertOk()->assertSee('Marco Díaz')->assertSee('5598765432')->assertSee('Pendiente');

        $admin->put(route('admin.reservations.update', $r), ['status' => 'confirmada'])->assertRedirect();
        $this->assertSame('confirmada', $r->fresh()->status->value);

        $admin->put(route('admin.reservations.update', $r), ['status' => 'cancelada'])->assertRedirect();
        $this->assertSame('cancelada', $r->fresh()->status->value);

        $admin->put(route('admin.reservations.update', $r), ['status' => 'inventado'])->assertSessionHasErrors('status');
    }

    public function test_status_filter_lists_only_that_status(): void
    {
        Reservation::create(['name' => 'Ana Pendiente', 'phone' => '5511111111', 'reserved_for' => now()->addDay()->toDateString(), 'reserved_time' => '14:00', 'party_size' => 2]);
        Reservation::create(['name' => 'Beto Cancelado', 'phone' => '5522222222', 'reserved_for' => now()->addDay()->toDateString(), 'reserved_time' => '15:00', 'party_size' => 2, 'status' => 'cancelada']);

        $this->actingAs($this->admin())->get(route('admin.reservations.index', ['estado' => 'cancelada']))
            ->assertOk()->assertSee('Beto Cancelado')->assertDontSee('Ana Pendiente');
    }

    public function test_only_admins_manage_reservations(): void
    {
        $r = Reservation::create(['name' => 'X', 'phone' => '5511111111', 'reserved_for' => now()->addDay()->toDateString(), 'reserved_time' => '14:00', 'party_size' => 2]);

        $this->get(route('admin.reservations.index'))->assertRedirect(route('login'));
        $this->actingAs($this->cook())->get(route('admin.reservations.index'))->assertForbidden();
        $this->actingAs($this->cook())->put(route('admin.reservations.update', $r), ['status' => 'confirmada'])->assertForbidden();
        $this->assertSame('pendiente', $r->fresh()->status->value);
    }
}
