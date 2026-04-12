<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivx\StoreFuelEntryRequest;
use App\Http\Requests\Drivx\UpdateFuelEntryRequest;
use App\Models\FuelEntry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FuelEntryController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicle = $request->user()->currentVehicle()->first(['id', 'name', 'preferred_currency', 'preferred_volume_unit']);
        $now = now();

        $entries = FuelEntry::query()
            ->when($vehicle, fn ($query) => $query->where('vehicle_id', $vehicle->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name,preferred_currency,preferred_volume_unit')
            ->latest('occurred_at')
            ->latest('id')
            ->get();

        $monthlyEntries = $entries->filter(fn (FuelEntry $entry) => optional($entry->occurred_at)?->isSameMonth($now));

        return Inertia::render('drivx/Fuel', [
            'vehicle' => $vehicle,
            'monthLabel' => $now->translatedFormat('F Y'),
            'summary' => [
                'entries' => $monthlyEntries->count(),
                'totalVolume' => (float) $monthlyEntries->sum('volume'),
                'totalCost' => (float) $monthlyEntries->sum('total_cost'),
            ],
            'entries' => $entries->map(fn (FuelEntry $entry) => [
                'id' => $entry->id,
                'vehicleId' => $entry->vehicle_id,
                'vehicle' => $entry->vehicle?->name,
                'occurredAt' => optional($entry->occurred_at)->toDateString(),
                'odometer' => $entry->odometer,
                'volume' => (float) $entry->volume,
                'totalCost' => (float) $entry->total_cost,
                'pricePerUnit' => (float) $entry->price_per_unit,
                'stationName' => $entry->station_name,
                'notes' => $entry->notes,
                'editHref' => route('fuel.edit', $entry->id),
            ])->values(),
        ]);
    }

    public function edit(Request $request, FuelEntry $fuelEntry): Response
    {
        abort_if($fuelEntry->vehicle?->user_id !== $request->user()->id, 403);

        return Inertia::render('drivx/EditFuel', [
            'fuelEntry' => [
                'id' => $fuelEntry->id,
                'occurredAt' => optional($fuelEntry->occurred_at)->toDateString(),
                'odometer' => $fuelEntry->odometer,
                'volume' => (float) $fuelEntry->volume,
                'totalCost' => (float) $fuelEntry->total_cost,
                'stationName' => $fuelEntry->station_name,
                'notes' => $fuelEntry->notes,
            ],
        ]);
    }

    public function store(StoreFuelEntryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $vehicle = $request->user()->currentVehicle()->firstOrFail();

        $validated['vehicle_id'] = $vehicle->id;
        $validated['price_per_unit'] = round($validated['total_cost'] / max($validated['volume'], 0.001), 3);
        $validated['is_full_tank'] = true;

        $vehicle->fuelEntries()->create($validated);
        $vehicle->update([
            'current_odometer' => max($vehicle->current_odometer ?? 0, $validated['odometer']),
        ]);

        return to_route('fuel.index')->with('status', 'fuel-created');
    }

    public function update(UpdateFuelEntryRequest $request, FuelEntry $fuelEntry): RedirectResponse
    {
        abort_if($fuelEntry->vehicle?->user_id !== $request->user()->id, 403);

        $validated = $request->validated();
        $validated['price_per_unit'] = round($validated['total_cost'] / max($validated['volume'], 0.001), 3);
        $validated['is_full_tank'] = true;

        $fuelEntry->update($validated);

        return to_route('fuel.index')->with('status', 'fuel-updated');
    }
}