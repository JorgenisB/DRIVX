<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Services\Drivx\LocalNotificationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocalNotificationController extends Controller
{
    public function sync(Request $request, LocalNotificationSyncService $service): JsonResponse
    {
        return response()->json([
            'success' => true,
            ...$service->syncUser($request->user()),
        ]);
    }
}