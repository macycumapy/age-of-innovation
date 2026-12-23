<?php

declare(strict_types=1);

namespace App\Domain\Fortify\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

final class QueuedVerifyEmail extends VerifyEmail implements ShouldQueueAfterCommit
{
    use Queueable;

    /** @return array<string, string> */
    public function viaQueues(): array
    {
        return ['mail' => 'mail'];
    }
}
