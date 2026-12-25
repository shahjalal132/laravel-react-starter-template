<?php

namespace App\Http\Middleware;

use App\Support\StarterContent;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),
                    'roles' => $user->roles->pluck('name')->toArray(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->toArray(),
                    'can_access_admin' => $user->canAccessAdmin(),
                ] : null,
            ],
            'settings' => [
                'general' => StarterContent::settingsGroup('general'),
                'seo' => StarterContent::settingsGroup('seo'),
            ],
            'locale' => [
                'current' => app()->getLocale(),
                'available' => ['en', 'bn'],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'message' => fn () => $request->session()->get('message'),
                'suspension_reason' => fn () => $request->session()->get('suspension_reason'),
            ],
        ];
    }
}
