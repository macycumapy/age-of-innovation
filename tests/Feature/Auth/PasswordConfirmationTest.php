<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('password.confirm'));

        $response->assertOk();

        $response->assertInertia(
            fn (Assert $page) => $page
            ->component('auth/ConfirmPassword'),
        );
    }

    public function test_password_confirmation_requires_authentication()
    {
        $response = $this->get(route('password.confirm'));

        $response->assertRedirect(route('login'));
    }

    public function test_incorrect_password_confirmation_returns_a_russian_error(): void
    {
        App::setLocale('ru');

        $this->actingAs(User::factory()->create())
            ->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => 'wrong-password'])
            ->assertRedirect(route('password.confirm'))
            ->assertSessionHasErrors(['password' => 'Неверный пароль.']);
    }
}
