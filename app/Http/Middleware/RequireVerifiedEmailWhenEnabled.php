<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Settings\Services\SettingsService;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Symfony\Component\HttpFoundation\Response;

final class RequireVerifiedEmailWhenEnabled extends EnsureEmailIsVerified
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function handle($request, Closure $next, $redirectToRoute = null): Response
    {
        return $this->settings->get()->emailVerificationEnabled
            ? parent::handle($request, $next, $redirectToRoute)
            : $next($request);
    }
}
