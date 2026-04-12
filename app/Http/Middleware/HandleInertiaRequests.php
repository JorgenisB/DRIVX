<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $nativeRuntime = (bool) config('nativephp-internal.running');

        // nativeBridge capability flags: only meaningful when function_exists('nativephp_can').
        // We no longer block camera/gallery buttons on the JS side based on these flags —
        // the JS always attempts native first. Keep the flags for any other consumers.
        $cameraAvailable = false;
        $galleryAvailable = false;
        if ($nativeRuntime && function_exists('nativephp_can')) {
            $cameraAvailable = (bool) nativephp_can('Camera.GetPhoto');
            $galleryAvailable = (bool) nativephp_can('Camera.PickMedia');
        } elseif ($nativeRuntime) {
            // Runtime detected but nativephp_can unavailable — assume camera plugin is installed
            $cameraAvailable = true;
            $galleryAvailable = true;
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'nativeRuntime' => $nativeRuntime,
            'nativeBridge' => [
                'cameraPhoto' => $cameraAvailable,
                'galleryPick' => $galleryAvailable,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
