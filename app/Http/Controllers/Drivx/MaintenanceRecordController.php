<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivx\StoreMaintenanceRecordRequest;
use App\Http\Requests\Drivx\UpdateMaintenanceRecordRequest;
use App\Models\MaintenanceRecord;
use App\Services\Drivx\LocalNotificationSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
class MaintenanceRecordController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicle = $request->user()->currentVehicle()->first(['id', 'name', 'preferred_currency']);

        $records = MaintenanceRecord::query()
            ->when($vehicle, fn ($query) => $query->where('vehicle_id', $vehicle->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('performed_at')
            ->latest('id')
            ->get();

        return Inertia::render('drivx/Maintenance', [
            'vehicle' => $vehicle,
            'records' => $records->map(fn (MaintenanceRecord $record) => [
                'id' => $record->id,
                'vehicleId' => $record->vehicle_id,
                'vehicle' => $record->vehicle?->name,
                'title' => $record->title,
                'category' => $record->category,
                'description' => $record->description,
                'performedAt' => optional($record->performed_at)->toDateString(),
                'odometer' => $record->odometer,
                'cost' => (float) $record->cost,
                'location' => $record->location,
                'attachmentUrl' => $record->attachment_path ? route('media.show', ['path' => $record->attachment_path]) : null,
                'nextDueAt' => optional($record->next_due_at)->toDateString(),
                'notes' => $record->notes,
                'editHref' => route('maintenance.edit', $record->id),
            ])->values(),
        ]);
    }

    public function edit(Request $request, MaintenanceRecord $maintenanceRecord): Response
    {
        abort_if($maintenanceRecord->vehicle?->user_id !== $request->user()->id, 403);

        return Inertia::render('drivx/EditMaintenance', [
            'maintenanceRecord' => [
                'id' => $maintenanceRecord->id,
                'title' => $maintenanceRecord->title,
                'category' => $maintenanceRecord->category,
                'description' => $maintenanceRecord->description,
                'performedAt' => optional($maintenanceRecord->performed_at)->toDateString(),
                'odometer' => $maintenanceRecord->odometer,
                'cost' => (float) $maintenanceRecord->cost,
                'location' => $maintenanceRecord->location,
                'attachmentUrl' => $maintenanceRecord->attachment_path ? route('media.show', ['path' => $maintenanceRecord->attachment_path]) : null,
                'nextDueAt' => optional($maintenanceRecord->next_due_at)->toDateString(),
                'notes' => $maintenanceRecord->notes,
            ],
        ]);
    }

    public function store(StoreMaintenanceRecordRequest $request, LocalNotificationSyncService $notificationSyncService): RedirectResponse
    {
        $validated = $request->validated();
        $vehicle = $request->user()->currentVehicle()->firstOrFail();

        if ($attachmentPath = $this->resolveAttachmentPath($request)) {
            $validated['attachment_path'] = $attachmentPath;
        }

        unset($validated['attachment'], $validated['native_attachment_path']);
        $validated['vehicle_id'] = $vehicle->id;

        $record = $vehicle->maintenanceRecords()->create($validated);
        $vehicle->update([
            'current_odometer' => max($vehicle->current_odometer ?? 0, $validated['odometer'] ?? 0),
        ]);
        $notificationSyncService->syncMaintenanceRecord($record);

        return to_route('maintenance.index')->with('status', 'maintenance-created');
    }

    public function update(UpdateMaintenanceRecordRequest $request, MaintenanceRecord $maintenanceRecord, LocalNotificationSyncService $notificationSyncService): RedirectResponse
    {
        abort_if($maintenanceRecord->vehicle?->user_id !== $request->user()->id, 403);

        $validated = $request->validated();

        if ($attachmentPath = $this->resolveAttachmentPath($request)) {
            if ($maintenanceRecord->attachment_path && Storage::disk('public')->exists($maintenanceRecord->attachment_path)) {
                Storage::disk('public')->delete($maintenanceRecord->attachment_path);
            }

            $validated['attachment_path'] = $attachmentPath;
        }

        unset($validated['attachment'], $validated['native_attachment_path']);

        $maintenanceRecord->update($validated);
        $notificationSyncService->syncMaintenanceRecord($maintenanceRecord->fresh());

        return to_route('maintenance.index')->with('status', 'maintenance-updated');
    }

    private function resolveAttachmentPath(Request $request): ?string
    {
        if ($request->hasFile('attachment')) {
            try {
                return $request->file('attachment')->store('maintenance', 'public');
            } catch (\Throwable) {
                return null;
            }
        }

        $nativeAttachmentPath = trim((string) $request->input('native_attachment_path', ''));

        if ($nativeAttachmentPath === '') {
            return null;
        }

        try {
            if (! file_exists($nativeAttachmentPath)) {
                return null;
            }

            Storage::disk('public')->makeDirectory('maintenance');

            $extension = strtolower(pathinfo($nativeAttachmentPath, PATHINFO_EXTENSION) ?: 'jpg');
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'], true)) {
                $extension = 'jpg';
            }

            $relativePath = 'maintenance/'.Str::uuid().'.'.$extension;
            $destinationPath = Storage::disk('public')->path($relativePath);

            $destDir = dirname($destinationPath);
            if (! is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }

            $moved = @copy($nativeAttachmentPath, $destinationPath);

            if (! $moved) {
                $content = @file_get_contents($nativeAttachmentPath);
                if ($content !== false) {
                    $moved = (@file_put_contents($destinationPath, $content) !== false);
                }
            }

            return ($moved && file_exists($destinationPath)) ? $relativePath : null;
        } catch (\Throwable) {
            return null;
        }
    }
}