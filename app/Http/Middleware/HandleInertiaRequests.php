<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'core_user_id' => $user->core_user_id,
                    'yota_id' => $user->yota_id,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'role' => $user->role,
                ] : null,
            ],
            'appUrl' => rtrim((string) config('app.url'), '/'),
            'accessUrl' => config('yota.access_url'),
            'flash' => [
                'success' => fn () => $request->session()->get('flash_success'),
                'error' => fn () => $request->session()->get('flash_error'),
                'submission_code' => fn () => $request->session()->get('submission_code'),
                'tracking_url' => fn () => $request->session()->get('tracking_url'),
                'submitter_name_saved' => fn () => $request->session()->get('submitter_name_saved'),
            ],
            'demoAuthEnabled' => app()->environment(['local', 'testing']),
        ];
    }
}
