<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Domain\Fortify\Notifications\QueuedResetPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
        App::setLocale('ru');
    }

    public function test_reset_password_link_screen_can_be_rendered()
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_reset_password_link_can_be_requested()
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'Запрос принят. Проверьте почту, чтобы получить ссылку для сброса пароля.');

        Queue::assertPushedOn('mail', SendQueuedNotifications::class, function (SendQueuedNotifications $job): bool {
            return $job->notification instanceof QueuedResetPassword
                && $job->channels === ['mail']
                && $job->shouldBeEncrypted;
        });
    }

    public function test_invalid_email_is_reported_in_russian(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'invalid-email'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Введите корректный адрес электронной почты.']);
    }

    public function test_password_reset_email_is_rendered_in_russian(): void
    {
        $user = User::factory()->make(['email' => 'player@example.test']);
        $mail = (new QueuedResetPassword('test-token'))->toMail($user);
        $markdown = app(Markdown::class);

        $this->assertSame('Восстановление пароля', $mail->subject);
        $this->assertSame(route('password.reset', ['token' => 'test-token', 'email' => $user->email]), $mail->actionUrl);

        foreach ([$markdown->render($mail->markdown, $mail->data()), $markdown->renderText($mail->markdown, $mail->data())] as $body) {
            $this->assertStringContainsString('Здравствуйте!', (string) $body);
            $this->assertStringContainsString('Мы получили запрос на сброс пароля для вашего аккаунта.', (string) $body);
            $this->assertStringContainsString('Ссылка действует 60 мин.', (string) $body);
            $this->assertStringContainsString('Если кнопка «Сбросить пароль» не работает', (string) $body);
            $this->assertStringContainsString('Все права защищены.', (string) $body);
        }
    }

    public function test_reset_password_screen_can_be_rendered()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, QueuedResetPassword::class, function (QueuedResetPassword $notification): bool {
            $response = $this->get(route('password.reset', $notification->token));

            $response->assertOk();

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, QueuedResetPassword::class, function (QueuedResetPassword $notification) use ($user): bool {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'Пароль изменён. Теперь можно войти с новым паролем.')
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors(['email' => 'Ссылка для сброса пароля недействительна или истекла.']);
    }

    public function test_new_password_validation_errors_are_reported_in_russian(): void
    {
        $user = User::factory()->create();
        $credentials = ['token' => Password::createToken($user), 'email' => $user->email];

        $this->post(route('password.update'), $credentials + ['password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors(['password' => 'Пароль должен содержать не менее 8 символов.']);

        $this->post(route('password.update'), $credentials + ['password' => 'new-password', 'password_confirmation' => 'different-password'])
            ->assertSessionHasErrors(['password' => 'Введённые пароли не совпадают.']);
    }
}
