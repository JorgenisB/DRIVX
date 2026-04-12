<?php

namespace App\Services\Drivx;

use App\Models\MaintenanceRecord;
use App\Models\Reminder;
use App\Models\User;
use App\Models\VehicleNote;
use Carbon\CarbonInterface;
use Ikromjon\LocalNotifications\Facades\LocalNotifications;

class LocalNotificationSyncService
{
    public function syncUser(User $user): array
    {
        $permission = $this->permissionStatus();

        if (! $this->canSchedule($permission)) {
            return [
                'permission' => $permission,
                'scheduled' => 0,
                'cancelled' => 0,
                'skipped' => 0,
            ];
        }

        $vehicleId = $user->currentVehicle()->first()?->id;

        $scheduled = 0;
        $cancelled = 0;
        $skipped = 0;

        Reminder::query()
            ->where('user_id', $user->id)
            ->when(
                $vehicleId,
                fn ($query) => $query->where(function ($scopedQuery) use ($vehicleId) {
                    $scopedQuery
                        ->whereNull('vehicle_id')
                        ->orWhere('vehicle_id', $vehicleId);
                }),
            )
            ->get()
            ->each(function (Reminder $reminder) use (&$scheduled, &$cancelled, &$skipped) {
                $result = $this->syncReminder($reminder);

                if ($result === 'scheduled') {
                    $scheduled++;
                } elseif ($result === 'cancelled') {
                    $cancelled++;
                } else {
                    $skipped++;
                }
            });

        MaintenanceRecord::query()
            ->when($vehicleId, fn ($query) => $query->where('vehicle_id', $vehicleId), fn ($query) => $query->whereRaw('1 = 0'))
            ->get()
            ->each(function (MaintenanceRecord $record) use (&$scheduled, &$cancelled, &$skipped) {
                $result = $this->syncMaintenanceRecord($record);

                if ($result === 'scheduled') {
                    $scheduled++;
                } elseif ($result === 'cancelled') {
                    $cancelled++;
                } else {
                    $skipped++;
                }
            });

        VehicleNote::query()
            ->where('user_id', $user->id)
            ->when($vehicleId, fn ($query) => $query->where('vehicle_id', $vehicleId), fn ($query) => $query->whereRaw('1 = 0'))
            ->get()
            ->each(function (VehicleNote $note) use (&$scheduled, &$cancelled, &$skipped) {
                $result = $this->syncVehicleNote($note);

                if ($result === 'scheduled') {
                    $scheduled++;
                } elseif ($result === 'cancelled') {
                    $cancelled++;
                } else {
                    $skipped++;
                }
            });

        return [
            'permission' => $permission,
            'scheduled' => $scheduled,
            'cancelled' => $cancelled,
            'skipped' => $skipped,
        ];
    }

    public function syncReminder(Reminder $reminder): string
    {
        $permission = $this->permissionStatus();

        if (! $this->canSchedule($permission)) {
            return 'skipped';
        }

        $timestamp = $this->notificationTimestamp($reminder->due_at);

        if ($reminder->status === 'completed' || $timestamp === null) {
            return $this->cancel($reminder->localNotificationId()) ? 'cancelled' : 'skipped';
        }

        $payload = [
            'title' => $reminder->title,
            'body' => $reminder->description ?: "Recordatorio {$reminder->category} en DRIVX.",
            'at' => $timestamp,
            'sound' => true,
            'badge' => 1,
            'data' => [
                'url' => '/reminders?filter=active',
                'type' => 'manual-reminder',
                'reminder_id' => $reminder->id,
            ],
        ];

        return $this->upsert($reminder->localNotificationId(), $payload) ? 'scheduled' : 'skipped';
    }

    public function syncMaintenanceRecord(MaintenanceRecord $record): string
    {
        $permission = $this->permissionStatus();

        if (! $this->canSchedule($permission)) {
            return 'skipped';
        }

        $timestamp = $this->notificationTimestamp($record->next_due_at);

        if ($timestamp === null) {
            return $this->cancel($this->maintenanceNotificationId($record)) ? 'cancelled' : 'skipped';
        }

        $body = $record->description ?: "Tienes mantenimiento pendiente de {$record->category} en DRIVX.";

        if ($record->next_due_odometer !== null) {
            $body .= " Próximo odómetro: {$record->next_due_odometer} km.";
        }

        $payload = [
            'title' => "Mantenimiento: {$record->title}",
            'body' => $body,
            'at' => $timestamp,
            'sound' => true,
            'badge' => 1,
            'data' => [
                'url' => '/reminders?filter=upcoming',
                'type' => 'maintenance-reminder',
                'maintenance_record_id' => $record->id,
            ],
        ];

        return $this->upsert($this->maintenanceNotificationId($record), $payload) ? 'scheduled' : 'skipped';
    }

    public function syncVehicleNote(VehicleNote $note): string
    {
        $permission = $this->permissionStatus();

        if (! $this->canSchedule($permission)) {
            return 'skipped';
        }

        $timestamp = $this->notificationTimestamp($note->occurred_at);

        if ($timestamp === null) {
            return $this->cancel($note->localNotificationId()) ? 'cancelled' : 'skipped';
        }

        $payload = [
            'title' => $note->title,
            'body' => $note->content,
            'at' => $timestamp,
            'sound' => true,
            'badge' => 1,
            'data' => [
                'url' => '/notes',
                'type' => 'vehicle-note',
                'note_id' => $note->id,
            ],
        ];

        return $this->upsert($note->localNotificationId(), $payload) ? 'scheduled' : 'skipped';
    }

    protected function permissionStatus(): ?string
    {
        return LocalNotifications::checkPermission()['status'] ?? null;
    }

    protected function canSchedule(?string $permission): bool
    {
        return config('nativephp-internal.running') && $permission === 'granted';
    }

    protected function notificationTimestamp(?CarbonInterface $date): ?int
    {
        if (! $date) {
            return null;
        }

        $triggerAt = $date->copy()->setTime(9, 0);

        return $triggerAt->isFuture() ? $triggerAt->timestamp : null;
    }

    protected function upsert(string $id, array $payload): bool
    {
        $updated = LocalNotifications::update($id, $payload);

        if (($updated['success'] ?? false) === true) {
            return true;
        }

        $scheduled = LocalNotifications::schedule([
            'id' => $id,
            ...$payload,
        ]);

        return ($scheduled['success'] ?? false) === true;
    }

    protected function cancel(string $id): bool
    {
        $result = LocalNotifications::cancel($id);

        return ($result['success'] ?? false) === true;
    }

    protected function maintenanceNotificationId(MaintenanceRecord $record): string
    {
        return "drivx-maintenance-{$record->id}";
    }
}