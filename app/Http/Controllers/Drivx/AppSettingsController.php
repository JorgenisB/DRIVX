<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppSettingsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $vehicle = $request->user()->currentVehicle()->first([
            'id',
            'name',
            'preferred_currency',
            'preferred_distance_unit',
            'license_plate',
        ]);

        return Inertia::render('drivx/Settings', [
            'vehicle' => $vehicle,
            'localNotificationsSyncUrl' => route('local-notifications.sync'),
        ]);
    }
}