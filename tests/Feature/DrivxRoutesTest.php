<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Reminder;
use App\Models\FuelEntry;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DrivxRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_the_drivx_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('vehicles.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('fuel.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('maintenance.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('expenses.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('history.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('reminders.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('notes.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('app-settings.index'))
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('local-notifications.sync'))
            ->assertOk();
    }

    public function test_authenticated_users_can_create_a_vehicle(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('vehicles.store'), [
            'name' => 'Mazda 3',
            'make' => 'Mazda',
            'model' => '3',
            'year' => 2022,
            'license_plate' => '1234ABC',
            'current_odometer' => 12000,
            'preferred_distance_unit' => 'km',
            'preferred_currency' => 'EUR',
        ]);

        $response->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseHas('vehicles', [
            'user_id' => $user->id,
            'name' => 'Mazda 3',
            'preferred_volume_unit' => 'gal',
        ]);
    }

    public function test_user_cannot_create_a_second_vehicle(): void
    {
        $user = User::factory()->create();

        Vehicle::query()->create([
            'user_id' => $user->id,
            'name' => 'Daily Driver',
            'preferred_distance_unit' => 'km',
            'preferred_volume_unit' => 'gal',
            'preferred_currency' => 'USD',
        ]);

        $this->actingAs($user)->post(route('vehicles.store'), [
            'name' => 'Second Car',
            'preferred_distance_unit' => 'km',
            'preferred_currency' => 'USD',
        ])->assertRedirect(route('vehicles.index'));

        $this->assertDatabaseCount('vehicles', 1);
    }

    public function test_dashboard_displays_vehicle_data_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        Vehicle::query()->create([
            'user_id' => $user->id,
            'name' => 'Daily Driver',
            'preferred_distance_unit' => 'km',
            'preferred_volume_unit' => 'l',
            'preferred_currency' => 'USD',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Daily Driver');
    }

    public function test_users_cannot_create_reminders_in_past_dates(): void
    {
        $user = User::factory()->create();

        Vehicle::query()->create([
            'user_id' => $user->id,
            'name' => 'Daily Driver',
            'preferred_distance_unit' => 'km',
            'preferred_volume_unit' => 'gal',
            'preferred_currency' => 'DOP',
        ]);

        $this->actingAs($user)
            ->from(route('reminders.index'))
            ->post(route('reminders.store'), [
                'title' => 'Seguro',
                'category' => 'Documentacion',
                'due_at' => Carbon::yesterday()->toDateString(),
                'status' => 'active',
            ])
            ->assertSessionHasErrors('due_at');

        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_users_can_open_the_reminder_edit_page(): void
    {
        $user = User::factory()->create();
        $vehicle = Vehicle::query()->create([
            'user_id' => $user->id,
            'name' => 'Daily Driver',
            'preferred_distance_unit' => 'km',
            'preferred_volume_unit' => 'gal',
            'preferred_currency' => 'DOP',
        ]);

        $reminder = Reminder::query()->create([
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'title' => 'Renovar seguro',
            'category' => 'Documentacion',
            'due_at' => Carbon::tomorrow()->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('reminders.edit', $reminder))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('drivx/EditReminder')
                ->where('reminder.title', 'Renovar seguro')
            );
    }

    public function test_dashboard_calculates_average_consumption_when_fuel_entries_have_distance_span(): void
    {
        $user = User::factory()->create();
        $vehicle = Vehicle::query()->create([
            'user_id' => $user->id,
            'name' => 'Daily Driver',
            'current_odometer' => 10200,
            'preferred_distance_unit' => 'km',
            'preferred_volume_unit' => 'gal',
            'preferred_currency' => 'DOP',
        ]);

        FuelEntry::query()->create([
            'vehicle_id' => $vehicle->id,
            'occurred_at' => Carbon::parse('2026-04-01')->toDateString(),
            'odometer' => 10000,
            'volume' => 8.0,
            'total_cost' => 1200,
            'price_per_unit' => 150,
            'station_name' => 'Shell',
            'is_full_tank' => true,
        ]);

        FuelEntry::query()->create([
            'vehicle_id' => $vehicle->id,
            'occurred_at' => Carbon::parse('2026-04-05')->toDateString(),
            'odometer' => 10200,
            'volume' => 7.5,
            'total_cost' => 1125,
            'price_per_unit' => 150,
            'station_name' => 'Texaco',
            'is_full_tank' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('primaryVehicle.averageConsumption', 7.8)
                ->where('primaryVehicle.averageConsumptionUnit', 'GAL/100km')
            );
    }
}