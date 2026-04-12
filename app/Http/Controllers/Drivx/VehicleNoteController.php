<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivx\StoreVehicleNoteRequest;
use App\Http\Requests\Drivx\UpdateVehicleNoteRequest;
use App\Models\VehicleNote;
use App\Services\Drivx\LocalNotificationSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehicleNoteController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicle = $request->user()->currentVehicle()->first(['id', 'name']);

        $notes = VehicleNote::query()
            ->where('user_id', $request->user()->id)
            ->when($vehicle, fn ($query) => $query->where('vehicle_id', $vehicle->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('occurred_at')
            ->latest('id')
            ->get();

        return Inertia::render('drivx/Notes', [
            'vehicle' => $vehicle,
            'notes' => $notes->map(fn (VehicleNote $note) => [
                'id' => $note->id,
                'vehicleId' => $note->vehicle_id,
                'vehicle' => $note->vehicle?->name,
                'title' => $note->title,
                'content' => $note->content,
                'kind' => $note->kind,
                'occurredAt' => optional($note->occurred_at)->toDateString(),
                'editHref' => route('notes.edit', $note->id),
            ])->values(),
        ]);
    }

    public function edit(Request $request, VehicleNote $vehicleNote): Response
    {
        abort_if($vehicleNote->user_id !== $request->user()->id, 403);

        return Inertia::render('drivx/EditNote', [
            'note' => [
                'id' => $vehicleNote->id,
                'title' => $vehicleNote->title,
                'content' => $vehicleNote->content,
                'kind' => $vehicleNote->kind,
                'occurredAt' => optional($vehicleNote->occurred_at)->toDateString(),
            ],
        ]);
    }

    public function store(StoreVehicleNoteRequest $request, LocalNotificationSyncService $notificationSyncService): RedirectResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;
        $validated['vehicle_id'] = $request->user()->currentVehicle()->firstOrFail()->id;

        $note = VehicleNote::query()->create($validated);
        $notificationSyncService->syncVehicleNote($note);

        return to_route('notes.index')->with('status', 'note-created');
    }

    public function update(UpdateVehicleNoteRequest $request, VehicleNote $vehicleNote, LocalNotificationSyncService $notificationSyncService): RedirectResponse
    {
        abort_if($vehicleNote->user_id !== $request->user()->id, 403);

        $vehicleNote->update($request->validated());
        $notificationSyncService->syncVehicleNote($vehicleNote->fresh());

        return to_route('notes.index')->with('status', 'note-updated');
    }
}