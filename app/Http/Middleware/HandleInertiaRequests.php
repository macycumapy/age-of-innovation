<?php

declare(strict_types=1);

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
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'publicSite' => [
                'supportEmail' => config()->string('public-site.support_email'),
                'seller' => config('public-site.seller'),
            ],
            'reverb' => config('reverb.client'),
            'auth' => [
                'user' => $request->user(),
                'canAccessAdmin' => $request->user()?->can('access-admin') ?? false,
            ],
            'sidebarOpen' => $request->cookie('sidebar_state') === 'true',
            'horizonUrl' => fn (): ?string => $request->user()?->can('access-admin')
                ? route('horizon.index')
                : null,
            'pulseUrl' => fn (): ?string => $request->user()?->can('viewPulse')
                ? route('pulse')
                : null,
        ];
    }
}
