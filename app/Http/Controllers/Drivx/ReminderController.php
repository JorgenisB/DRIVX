<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivx\StoreReminderRequest;
use App\Http\Requests\Drivx\UpdateReminderRequest;
use App\Models\MaintenanceRecord;
use App\Models\Reminder;
use App\Services\Drivx\LocalNotificationSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReminderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filter = $request->string('filter')->toString() ?: 'active';
        $currentVehicle = $user->currentVehicle()->first(['id', 'name']);
        $today = now()->startOfDay();

        $manualRemindersQuery = Reminder::query()
            ->where('user_id', $user->id)
            ->when(
                $currentVehicle,
                fn ($query) => $query->where(function ($scopedQuery) use ($currentVehicle) {
                    $scopedQuery
                        ->whereNull('vehicle_id')
                        ->orWhere('vehicle_id', $currentVehicle->id);
                }),
            )
            ->latest('due_at')
            ->latest('id');

        $manualReminders = $manualRemindersQuery
            ->get()
            ->map(function (Reminder $reminder) use ($today) {
                $status = $reminder->status;
                if ($status !== 'completed' && $reminder->due_at && $reminder->due_at->lt($today)) {
                    $status = 'overdue';
                } elseif ($status !== 'completed' && $reminder->due_at && $reminder->due_at->lte($today->copy()->addDays(7))) {
                    $status = 'upcoming';
                } elseif ($status !== 'completed') {
                    $status = 'active';
                }

                return [
                    'id' => $reminder->id,
                    'kind' => 'manual',
                    'title' => $reminder->title,
                    'description' => $reminder->description,
                    'category' => $reminder->category,
                    'dueAt' => optional($reminder->due_at)->toDateString(),
                    'status' => $status,
                    'editHref' => route('reminders.edit', ['reminder' => $reminder->id, 'filter' => request('filter', 'active')]),
                ];
            });

        $maintenanceReminders = MaintenanceRecord::query()
            ->when($currentVehicle, fn ($query) => $query->where('vehicle_id', $currentVehicle->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name,current_odometer')
            ->where(function ($query) {
                $query->whereNotNull('next_due_at')
                    ->orWhereNotNull('next_due_odometer');
            })
            ->get()
            ->map(function (MaintenanceRecord $record) use ($today) {
                $status = 'active';

                if ($record->next_due_at && $record->next_due_at->lt($today)) {
                    $status = 'overdue';
                } elseif ($record->next_due_at && $record->next_due_at->lte($today->copy()->addDays(7))) {
                    $status = 'upcoming';
                }

                if (
                    $record->next_due_odometer !== null
                    && $record->vehicle
                    && $record->vehicle->current_odometer >= $record->next_due_odometer
                ) {
                    $status = 'overdue';
                }

                return [
                    'id' => "maintenance-{$record->id}",
                    'kind' => 'system',
                    'title' => $record->title,
                    'description' => $record->description,
                    'category' => 'maintenance',
                    'dueAt' => optional($record->next_due_at)->toDateString(),
                    'dueOdometer' => $record->next_due_odometer,
                    'status' => $status,
                ];
            });

        $items = collect($manualReminders)
            ->merge(collect($maintenanceReminders))
            ->filter(function (array $item) use ($filter) {
                return match ($filter) {
                    'upcoming' => $item['status'] === 'upcoming',
                    'overdue' => $item['status'] === 'overdue',
                    default => in_array($item['status'], ['active', 'upcoming'], true),
                };
            })
            ->sortBy(fn (array $item) => Carbon::parse($item['dueAt'] ?? now()->addYear()))
            ->values();

        return Inertia::render('drivx/Reminders', [
            'filter' => $filter,
            'items' => $items,
            'minDueAt' => now()->addDay()->toDateString(),
            'summary' => [
                'active' => $manualReminders->whereIn('status', ['active', 'upcoming'])->count() + $maintenanceReminders->whereIn('status', ['active', 'upcoming'])->count(),
                'overdue' => $manualReminders->where('status', 'overdue')->count() + $maintenanceReminders->where('status', 'overdue')->count(),
                'upcomingMaintenance' => $maintenanceReminders->count(),
            ],
        ]);
    }

    public function edit(Request $request, Reminder $reminder): Response
    {
        abort_if($reminder->user_id !== $request->user()->id, 403);

        return Inertia::render('drivx/EditReminder', [
            'filter' => $request->string('filter')->toString() ?: 'active',
            'minDueAt' => now()->addDay()->toDateString(),
            'reminder' => [
                'id' => $reminder->id,
                'title' => $reminder->title,
                'description' => $reminder->description,
                'category' => $reminder->category,
                'dueAt' => optional($reminder->due_at)->toDateString(),
                'status' => $reminder->status,
            ],
        ]);
    }

    public function store(StoreReminderRequest $request, LocalNotificationSyncService $notificationSyncService): RedirectResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['vehicle_id'] = $request->user()->currentVehicle()->first()?->id;

        $reminder = Reminder::query()->create($validated);
        $notificationSyncService->syncReminder($reminder);

        return to_route('reminders.index')->with('status', 'reminder-created');
    }

    public function update(UpdateReminderRequest $request, Reminder $reminder, LocalNotificationSyncService $notificationSyncService): RedirectResponse
    {
        abort_if($reminder->user_id !== $request->user()->id, 403);

        $validated = $request->validated();
        $validated['vehicle_id'] = $request->user()->currentVehicle()->first()?->id;

        $reminder->update($validated);
        $notificationSyncService->syncReminder($reminder->fresh());

        return to_route('reminders.index', ['filter' => $request->string('filter')->toString() ?: 'active'])
            ->with('status', 'reminder-updated');
    }
}