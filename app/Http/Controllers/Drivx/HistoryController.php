<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FuelEntry;
use App\Models\MaintenanceRecord;
use App\Models\VehicleNote;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $type = $request->string('type')->toString();
        $currentVehicle = $user->currentVehicle()->first(['id', 'name']);

        $currentVehicleId = $currentVehicle?->id;

        $fuel = FuelEntry::query()
            ->when($currentVehicleId, fn ($query) => $query->where('vehicle_id', $currentVehicleId), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('occurred_at')
            ->get()
            ->map(fn (FuelEntry $entry) => [
                'id' => "fuel-{$entry->id}",
                'type' => 'fuel',
                'label' => 'Combustible',
                'title' => $entry->station_name ?: 'Carga de combustible',
                'vehicle' => $entry->vehicle?->name,
                'date' => optional($entry->occurred_at)->toDateString(),
                'amount' => (float) $entry->total_cost,
                'meta' => trim("{$entry->volume} L · {$entry->odometer} km"),
            ]);

        $maintenance = MaintenanceRecord::query()
            ->when($currentVehicleId, fn ($query) => $query->where('vehicle_id', $currentVehicleId), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('performed_at')
            ->get()
            ->map(fn (MaintenanceRecord $record) => [
                'id' => "maintenance-{$record->id}",
                'type' => 'maintenance',
                'label' => 'Mantenimiento',
                'title' => $record->title,
                'vehicle' => $record->vehicle?->name,
                'date' => optional($record->performed_at)->toDateString(),
                'amount' => (float) $record->cost,
                'meta' => trim("{$record->category} · {$record->location}"),
            ]);

        $expenses = Expense::query()
            ->when($currentVehicleId, fn ($query) => $query->where('vehicle_id', $currentVehicleId), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('occurred_at')
            ->get()
            ->map(fn (Expense $expense) => [
                'id' => "expense-{$expense->id}",
                'type' => 'expense',
                'label' => 'Gasto',
                'title' => $expense->title,
                'vehicle' => $expense->vehicle?->name,
                'date' => optional($expense->occurred_at)->toDateString(),
                'amount' => (float) $expense->amount,
                'meta' => $expense->category,
            ]);

        $notes = VehicleNote::query()
            ->where('user_id', $user->id)
            ->when($currentVehicleId, fn ($query) => $query->where('vehicle_id', $currentVehicleId), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('occurred_at')
            ->get()
            ->map(fn (VehicleNote $note) => [
                'id' => "note-{$note->id}",
                'type' => 'note',
                'label' => $note->kind === 'event' ? 'Evento' : 'Nota',
                'title' => $note->title,
                'vehicle' => $note->vehicle?->name,
                'date' => optional($note->occurred_at)->toDateString(),
                'amount' => null,
                'meta' => $note->content,
            ]);

        $items = collect()
            ->merge($fuel)
            ->merge($maintenance)
            ->merge($expenses)
            ->merge($notes)
            ->when($type !== '' && $type !== 'all', fn ($collection) => $collection->where('type', $type))
            ->sortByDesc(fn (array $item) => Carbon::parse($item['date'] ?? now()))
            ->values();

        return Inertia::render('drivx/History', [
            'filters' => [
                'type' => $type === '' ? 'all' : $type,
            ],
            'currentVehicleName' => $currentVehicle?->name,
            'items' => $items,
        ]);
    }
}