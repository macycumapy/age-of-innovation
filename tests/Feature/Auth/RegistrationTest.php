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
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_registration_queues_verification_and_requires_it_before_playing(): void
    {
        Setting::factory()->create(['key' => SettingKey::EmailVerificationEnabled->value, 'value' => true]);
        Queue::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('games.index', absolute: false));

        $user = auth()->user();
        $this->assertInstanceOf(User::class, $user);
        $this->assertFalse($user->hasVerifiedEmail());

        Queue::assertPushedOn('mail', SendQueuedNotifications::class, function (SendQueuedNotifications $job) use ($user): bool {
            return $job->notification instanceof QueuedVerifyEmail
                && $job->channels === ['mail']
                && $job->notifiables->contains($user);
        });

        $this->get(route('games.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/VerifyEmail')
            ->where('auth.user.email', 'test@example.com'));
    }

    public function test_registration_allows_access_without_email_verification_by_default(): void
    {
        Queue::fake();

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('games.index', absolute: false));

        $this->assertAuthenticated();
        Queue::assertNotPushed(SendQueuedNotifications::class);

        $this->get(route('games.index'))->assertOk();
        $this->get(route('appearance.edit'))->assertOk();
        $this->get(route('profile.edit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mustVerifyEmail', false));
        $this->get(route('verification.notice'))->assertNotFound();
        $this->post(route('verification.send'))->assertNotFound();
        $this->post(route('logout'));
        $this->get(route('password.request'))->assertOk();

        $this->assertFalse((new QueuedVerifyEmail())->shouldSend());
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'passwor',
            'password_confirmation' => 'passwor',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
