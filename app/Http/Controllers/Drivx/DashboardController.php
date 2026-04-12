<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FuelEntry;
use App\Models\MaintenanceRecord;
use App\Models\Reminder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $primaryVehicle = $user->currentVehicle()
            ->with([
                'fuelEntries' => fn ($query) => $query->latest('occurred_at')->limit(1),
                'maintenanceRecords' => fn ($query) => $query
                    ->where(function ($maintenanceQuery) {
                        $maintenanceQuery
                            ->whereNotNull('next_due_at')
                            ->orWhereNotNull('next_due_odometer');
                    })
                    ->orderBy('next_due_at')
                    ->orderBy('next_due_odometer')
                    ->limit(1),
            ])
            ->first();

        $vehicleIds = collect([$primaryVehicle?->id])->filter();
        $now = now();
        $previousMonth = $now->copy()->subMonthNoOverflow();

        $fuelSpend = (float) FuelEntry::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->sum('total_cost');

        $expenseSpend = (float) Expense::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->sum('amount');

        $maintenanceSpend = (float) MaintenanceRecord::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->sum('cost');

        $monthlyFuelSpend = (float) FuelEntry::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereMonth('occurred_at', $now->month)
            ->whereYear('occurred_at', $now->year)
            ->sum('total_cost');

        $monthlyExpenseSpend = (float) Expense::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereMonth('occurred_at', $now->month)
            ->whereYear('occurred_at', $now->year)
            ->sum('amount');

        $monthlyMaintenanceSpend = (float) MaintenanceRecord::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereMonth('performed_at', $now->month)
            ->whereYear('performed_at', $now->year)
            ->sum('cost');

        $previousMonthlyFuelSpend = (float) FuelEntry::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereMonth('occurred_at', $previousMonth->month)
            ->whereYear('occurred_at', $previousMonth->year)
            ->sum('total_cost');

        $previousMonthlyExpenseSpend = (float) Expense::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereMonth('occurred_at', $previousMonth->month)
            ->whereYear('occurred_at', $previousMonth->year)
            ->sum('amount');

        $previousMonthlyMaintenanceSpend = (float) MaintenanceRecord::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereMonth('performed_at', $previousMonth->month)
            ->whereYear('performed_at', $previousMonth->year)
            ->sum('cost');

        $upcomingMaintenance = MaintenanceRecord::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->with('vehicle:id,name,current_odometer')
            ->where(function ($query) use ($now) {
                $query->whereDate('next_due_at', '<=', $now->copy()->addDays(30))
                    ->orWhereColumn('next_due_odometer', '<=', 'vehicles.current_odometer');
            })
            ->join('vehicles', 'vehicles.id', '=', 'maintenance_records.vehicle_id')
            ->select('maintenance_records.*')
            ->orderBy('next_due_at')
            ->orderBy('next_due_odometer')
            ->limit(5)
            ->get();

        $recentActivity = collect()
            ->merge(
                FuelEntry::query()
                    ->whereIn('vehicle_id', $vehicleIds)
                    ->with('vehicle:id,name')
                    ->latest('occurred_at')
                    ->limit(4)
                    ->get()
                    ->map(fn (FuelEntry $entry) => [
                        'id' => "fuel-{$entry->id}",
                        'type' => 'fuel',
                        'title' => 'Fuel refill',
                        'vehicle' => $entry->vehicle?->name,
                        'date' => optional($entry->occurred_at)->toDateString(),
                        'amount' => (float) $entry->total_cost,
                        'meta' => trim("{$entry->volume} L · {$entry->odometer} km"),
                    ])
            )
            ->merge(
                MaintenanceRecord::query()
                    ->whereIn('vehicle_id', $vehicleIds)
                    ->with('vehicle:id,name')
                    ->latest('performed_at')
                    ->limit(4)
                    ->get()
                    ->map(fn (MaintenanceRecord $record) => [
                        'id' => "maintenance-{$record->id}",
                        'type' => 'maintenance',
                        'title' => $record->title,
                        'vehicle' => $record->vehicle?->name,
                        'date' => optional($record->performed_at)->toDateString(),
                        'amount' => (float) $record->cost,
                        'meta' => trim("{$record->category} · {$record->odometer} km"),
                    ])
            )
            ->merge(
                Expense::query()
                    ->whereIn('vehicle_id', $vehicleIds)
                    ->with('vehicle:id,name')
                    ->latest('occurred_at')
                    ->limit(4)
                    ->get()
                    ->map(fn (Expense $expense) => [
                        'id' => "expense-{$expense->id}",
                        'type' => 'expense',
                        'title' => $expense->title,
                        'vehicle' => $expense->vehicle?->name,
                        'date' => optional($expense->occurred_at)->toDateString(),
                        'amount' => (float) $expense->amount,
                        'meta' => $expense->category,
                    ])
            )
            ->sortByDesc(fn (array $activity) => Carbon::parse($activity['date'] ?? now()))
            ->take(8)
            ->values();

        $nextManualReminder = Reminder::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->whereDate('due_at', '>=', $now->toDateString())
            ->when(
                $primaryVehicle,
                fn ($query) => $query->where(function ($reminderQuery) use ($primaryVehicle) {
                    $reminderQuery
                        ->whereNull('vehicle_id')
                        ->orWhere('vehicle_id', $primaryVehicle->id);
                }),
            )
            ->orderBy('due_at')
            ->first();

        $averageConsumption = null;
        $averageConsumptionUnit = null;
        if ($primaryVehicle) {
            $entries = FuelEntry::query()
                ->where('vehicle_id', $primaryVehicle->id)
                ->orderBy('occurred_at')
                ->get(['odometer', 'volume']);

            if ($entries->isNotEmpty()) {
                $odometerPoints = $entries
                    ->pluck('odometer')
                    ->push($primaryVehicle->current_odometer)
                    ->filter(fn ($value) => $value !== null)
                    ->map(fn ($value) => (int) $value)
                    ->unique()
                    ->sort()
                    ->values();

                $distance = $odometerPoints->count() > 1
                    ? max(0, $odometerPoints->last() - $odometerPoints->first())
                    : 0;

                $volume = (float) $entries->sum('volume');

                $averageConsumption = $distance > 0 && $volume > 0
                    ? round(($volume / $distance) * 100, 1)
                    : null;

                if ($averageConsumption !== null) {
                    $averageConsumptionUnit = sprintf('%s/100km', strtoupper($primaryVehicle->preferred_volume_unit ?: 'gal'));
                }
            }
        }

        $nextMaintenance = $primaryVehicle?->maintenanceRecords->first();

        return Inertia::render('Dashboard', [
            'summary' => [
                'vehiclesCount' => $primaryVehicle ? 1 : 0,
                'fuelSpend' => $fuelSpend,
                'expenseSpend' => $expenseSpend,
                'maintenanceSpend' => $maintenanceSpend,
                'totalSpend' => $fuelSpend + $expenseSpend + $maintenanceSpend,
                'upcomingMaintenanceCount' => $upcomingMaintenance->count(),
                'monthlySpend' => $monthlyFuelSpend + $monthlyExpenseSpend + $monthlyMaintenanceSpend,
                'previousMonthlySpend' => $previousMonthlyFuelSpend + $previousMonthlyExpenseSpend + $previousMonthlyMaintenanceSpend,
            ],
            'primaryVehicle' => $primaryVehicle ? [
                'id' => $primaryVehicle->id,
                'name' => $primaryVehicle->name,
                'make' => $primaryVehicle->make,
                'model' => $primaryVehicle->model,
                'photoUrl' => $primaryVehicle->photoUrl(),
                'currentOdometer' => $primaryVehicle->current_odometer,
                'nextMaintenance' => $nextMaintenance ? [
                    'title' => $nextMaintenance->title,
                    'dueAt' => optional($nextMaintenance->next_due_at)->toDateString(),
                    'dueOdometer' => $nextMaintenance->next_due_odometer,
                ] : null,
                'nextReminder' => $nextManualReminder ? [
                    'title' => $nextManualReminder->title,
                    'dueAt' => optional($nextManualReminder->due_at)->toDateString(),
                ] : null,
                'averageConsumption' => $averageConsumption,
                'averageConsumptionUnit' => $averageConsumptionUnit,
            ] : null,
            'vehicles' => collect([$primaryVehicle])->filter()->map(function ($vehicle) {
                $nextMaintenance = $vehicle->maintenanceRecords->first();

                return [
                    'id' => $vehicle->id,
                    'name' => $vehicle->name,
                    'photoUrl' => $vehicle->photoUrl(),
                    'subtitle' => trim(collect([$vehicle->make, $vehicle->model, $vehicle->year])->filter()->implode(' ')),
                    'currentOdometer' => $vehicle->current_odometer,
                    'licensePlate' => $vehicle->license_plate,
                    'lastFuelAt' => optional($vehicle->fuelEntries->first()?->occurred_at)->toDateString(),
                    'nextMaintenanceTitle' => $nextMaintenance?->title,
                    'nextMaintenanceAt' => optional($nextMaintenance?->next_due_at)->toDateString(),
                    'nextMaintenanceOdometer' => $nextMaintenance?->next_due_odometer,
                ];
            })->values(),
            'upcomingMaintenance' => $upcomingMaintenance->map(fn (MaintenanceRecord $record) => [
                'id' => $record->id,
                'title' => $record->title,
                'vehicle' => $record->vehicle?->name,
                'nextDueAt' => optional($record->next_due_at)->toDateString(),
                'nextDueOdometer' => $record->next_due_odometer,
            ])->values(),
            'recentActivity' => $recentActivity,
        ]);
    }
}