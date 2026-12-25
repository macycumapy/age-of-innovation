<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\GameSession\Services\GameChangeSignal;
use App\Domain\GameSession\Services\GameWaitObserver;
use App\Events\GameChanged;
use App\Events\GamePlayersChanged;
use App\Mcp\Server\Services\GameWaitMetrics;
use App\Mcp\Server\Services\RedisGameChangeSignal;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Observers\GameObserver;
use App\Observers\GamePlayerObserver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Reverb\Pulse\Recorders\ReverbConnections;
use Laravel\Reverb\Pulse\Recorders\ReverbMessages;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        config()->set([
            'pulse.recorders.'.ReverbConnections::class => ['sample_rate' => 1],
            'pulse.recorders.'.ReverbMessages::class => ['sample_rate' => 1],
        ]);

        $this->app->bind(GameChangeSignal::class, RedisGameChangeSignal::class);
        $this->app->bind(GameWaitObserver::class, GameWaitMetrics::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Inertia::disableSsr(fn (): bool => ! config()->boolean('inertia.ssr.enabled') || ! request()->routeIs('home', 'rules', 'pricing', 'offer', 'privacy'));

        Gate::define(
            'access-admin',
            fn (User $user): bool =>
            (string) $user->id === (string) config('auth.admin_user_id')
        );
        Gate::define('viewPulse', fn (User $user): bool => $user->can('access-admin'));

        Game::observe(GameObserver::class);
        GamePlayer::observe(GamePlayerObserver::class);

        Event::listen([GameChanged::class, GamePlayersChanged::class], function (GameChanged|GamePlayersChanged $event): void {
            DB::afterCommit(fn () => $this->app->make(GameChangeSignal::class)->publish($event->gameId));
        });

        Model::shouldBeStrict(! $this->app->isProduction());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => Password::min(8));
    }
}
