<?php

declare(strict_types=1);

namespace App\Domain\Fortify\Notifications;

use App\Domain\Settings\Services\SettingsService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

final class QueuedVerifyEmail extends VerifyEmail implements ShouldQueueAfterCommit
{
    use Queueable;

    public function shouldSend(): bool
    {
        return app(SettingsService::class)->get()->emailVerificationEnabled;
    }

    /** @return array<string, string> */
    public function viaQueues(): array
    {
        return ['mail' => 'mail'];
    }
}
