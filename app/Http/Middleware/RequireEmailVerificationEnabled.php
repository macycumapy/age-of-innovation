<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Settings\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireEmailVerificationEnabled
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('verification.*')) {
            abort_unless($this->settings->get()->emailVerificationEnabled, 404);
        }

        return $next($request);
    }
}
