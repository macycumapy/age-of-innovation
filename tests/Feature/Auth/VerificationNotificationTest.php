<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Domain\Fortify\Notifications\QueuedVerifyEmail;
use App\Domain\Settings\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VerificationNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::factory()->create(['key' => SettingKey::EmailVerificationEnabled->value, 'value' => true]);
    }

    public function test_sends_verification_notification(): void
    {
        Queue::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        Queue::assertPushedOn('mail', SendQueuedNotifications::class, function (SendQueuedNotifications $job): bool {
            return $job->notification instanceof QueuedVerifyEmail && $job->channels === ['mail'];
        });
    }

    public function test_does_not_send_verification_notification_if_email_is_verified(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect(route('games.index', absolute: false));

        Queue::assertNotPushed(SendQueuedNotifications::class);
    }
}
