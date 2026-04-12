<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivx\StoreVehicleRequest;
use App\Http\Requests\Drivx\UpdateVehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
class VehicleController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicle = Vehicle::query()
            ->where('user_id', $request->user()->id)
            ->withCount(['fuelEntries', 'maintenanceRecords', 'expenses'])
            ->latest()
            ->first();

        return Inertia::render('drivx/Vehicles', [
            'vehicle' => $vehicle ? [
                'id' => $vehicle->id,
                'name' => $vehicle->name,
                'make' => $vehicle->make,
                'model' => $vehicle->model,
                'year' => $vehicle->year,
                'licensePlate' => $vehicle->license_plate,
                'vin' => $vehicle->vin,
                'photoUrl' => $vehicle->photoUrl(),
                'currentOdometer' => $vehicle->current_odometer,
                'fuelEntriesCount' => $vehicle->fuel_entries_count,
                'maintenanceRecordsCount' => $vehicle->maintenance_records_count,
                'expensesCount' => $vehicle->expenses_count,
                'preferredCurrency' => $vehicle->preferred_currency ?: 'DOP',
                'preferredDistanceUnit' => $vehicle->preferred_distance_unit,
                'notes' => $vehicle->notes,
            ] : null,
        ]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        if ($request->user()->vehicles()->exists()) {
            return to_route('vehicles.index')->with('status', 'vehicle-already-exists');
        }

        $validated = $request->validated();

        if ($photoPath = $this->resolvePhotoPath($request)) {
            $validated['photo_path'] = $photoPath;
        }

        unset($validated['photo'], $validated['native_photo_path']);

        $request->user()->vehicles()->create($validated);

        return to_route('vehicles.index')->with('status', 'vehicle-created');
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        abort_if($vehicle->user_id !== $request->user()->id, 403);

        $validated = $request->validated();

        if ($photoPath = $this->resolvePhotoPath($request)) {
            if ($vehicle->photo_path && Storage::disk('public')->exists($vehicle->photo_path)) {
                Storage::disk('public')->delete($vehicle->photo_path);
            }

            $validated['photo_path'] = $photoPath;
        }

        unset($validated['photo'], $validated['native_photo_path']);

        $vehicle->update($validated);

        return to_route('vehicles.index')->with('status', 'vehicle-updated');
    }

    private function resolvePhotoPath(Request $request): ?string
    {
        if ($request->hasFile('photo')) {
            try {
                return $request->file('photo')->store('vehicles', 'public');
            } catch (\Throwable) {
                return null;
            }
        }

        $nativePhotoPath = trim((string) $request->input('native_photo_path', ''));

        if ($nativePhotoPath === '') {
            return null;
        }

        try {
            if (! file_exists($nativePhotoPath)) {
                return null;
            }

            Storage::disk('public')->makeDirectory('vehicles');

            $extension = strtolower(pathinfo($nativePhotoPath, PATHINFO_EXTENSION) ?: 'jpg');
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'], true)) {
                $extension = 'jpg';
            }

            $relativePath = 'vehicles/'.Str::uuid().'.'.$extension;
            $destinationPath = Storage::disk('public')->path($relativePath);

            $destDir = dirname($destinationPath);
            if (! is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }

            $moved = @copy($nativePhotoPath, $destinationPath);

            if (! $moved) {
                $content = @file_get_contents($nativePhotoPath);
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