<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Billing\Enums\BillingEntryType;
use App\Domain\Game\Enums\GameStatus;
use App\Domain\GameEngine\Board\Enums\MapVariant;
use App\Domain\GameEngine\Enums\GameActionType;
use App\Models\BillingEntry;
use App\Models\BillingWallet;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\HostingSubscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BillingDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['billing.monthly_price_minor' => 3000]);
    }

    public function test_all_authenticated_users_can_use_their_own_wallet(): void
    {
        [$organizer, $anotherOrganizer] = User::factory()->count(2)->create()->all();

        $this->get(route('billing.show'))->assertRedirect(route('login'));
        $this->postJson(route('billing.top-up'), $this->chargeRequest())->assertUnauthorized();

        $topUp = $this->chargeRequest();
        $otherWallet = BillingWallet::factory()->create(['user_id' => $anotherOrganizer->id, 'balance_minor' => 6000]);
        BillingEntry::factory()->create([
            'billing_wallet_id' => $otherWallet->id,
            'amount_minor' => 6000,
            'reference' => $topUp['request_id'],
        ]);

        $this->actingAs($organizer)
            ->get(route('billing.show'))
            ->assertInertia(fn (Assert $page): Assert => $page->component('settings/Billing')
                ->where('billing.balanceMinor', 0)
                ->where('billing.active', false)
                ->where('billing.priceMinor', 3000)
                ->has('billing.history', 0));

        $this->assertDatabaseMissing('billing_wallets', ['user_id' => $organizer->id]);

        $this->post(route('billing.top-up'), [
            ...$topUp,
            'user_id' => $anotherOrganizer->id,
        ])->assertRedirect(route('billing.show'));
        $this->assertDatabaseHas('billing_wallets', ['user_id' => $organizer->id, 'balance_minor' => 3000]);
        $this->assertSame(6000, $otherWallet->refresh()->balance_minor);
        $this->assertDatabaseCount('billing_entries', 2);

        $this->actingAs($anotherOrganizer)
            ->get(route('billing.show'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('billing.balanceMinor', 6000));
    }

    public function test_locking_a_wallet_does_not_update_it(): void
    {
        $owner = User::factory()->create();
        $updatedAt = now()->subDay()->startOfSecond();
        $wallet = BillingWallet::factory()->create(['user_id' => $owner->id, 'updated_at' => $updatedAt]);

        $locked = DB::transaction(fn (): BillingWallet => BillingWallet::query()->lockForUser($owner));

        $this->assertTrue($locked->is($wallet));
        $this->assertEquals($updatedAt, $wallet->refresh()->updated_at);
    }

    public function test_invalid_top_up_returns_russian_errors(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('billing.top-up'), ['amount' => 0, 'request_id' => 'invalid-id'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.amount.0', 'Сумма должна быть больше нуля.')
            ->assertJsonPath('errors.request_id.0', 'Не удалось проверить запрос. Обновите страницу и попробуйте ещё раз.');
    }

    public function test_checking_for_an_entry_does_not_add_a_lock(): void
    {
        $wallet = BillingWallet::factory()->create();
        $entry = BillingEntry::factory()->create(['billing_wallet_id' => $wallet->id]);
        $query = BillingEntry::query();

        $this->assertTrue($query->hasEntry($wallet, $entry->type, $entry->reference));
        $this->assertNull($query->getQuery()->lock);
    }

    public function test_billing_history_keeps_the_overview_shape_across_pages(): void
    {
        $owner = User::factory()->create();
        $wallet = BillingWallet::factory()->create(['user_id' => $owner->id]);
        $entries = BillingEntry::factory()->count(21)->create(['billing_wallet_id' => $wallet->id]);
        BillingEntry::factory()->create();

        $this->actingAs($owner)
            ->get(route('billing.show'))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('billing.history', 20)
                ->where('billing.history.0.id', $entries->last()->id)
                ->where('billing.previousPage', null)
                ->where('billing.nextPage', 2));

        $this->get(route('billing.show', ['page' => 2]))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('billing.history', 1)
                ->where('billing.history.0.id', $entries->first()->id)
                ->where('billing.previousPage', 1)
                ->where('billing.nextPage', null));
    }

    public function test_top_up_and_confirmed_activation_only_apply_once(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $this->postJson(route('billing.activate'), $this->chargeRequest())->assertJsonValidationErrors('billing');
        $this->postJson(route('billing.top-up'), $this->chargeRequest(1))->assertJsonValidationErrors('billing');
        $this->assertDatabaseCount('billing_wallets', 0);
        $this->assertDatabaseCount('billing_entries', 0);

        $topUp = $this->chargeRequest();
        $this->post(route('billing.top-up'), $topUp)->assertRedirect(route('billing.show'));
        $this->post(route('billing.top-up'), $topUp)->assertRedirect(route('billing.show'));
        $this->get(route('billing.show'))->assertInertia(fn (Assert $page): Assert => $page
            ->where('billing.balanceMinor', 3000)
            ->where('billing.active', false)
            ->where('billing.history.0.type', 'test_top_up'));
        $this->assertDatabaseCount('hosting_subscriptions', 0);

        $activation = $this->chargeRequest();
        $this->post(route('billing.activate'), $activation)->assertRedirect(route('billing.show'));
        $this->post(route('billing.activate'), $activation)->assertRedirect(route('billing.show'));
        $this->get(route('billing.show'))->assertInertia(fn (Assert $page): Assert => $page
            ->where('billing.balanceMinor', 0)
            ->where('billing.active', true)
            ->where('billing.autoRenews', true)
            ->where('billing.renewalPriceMinor', 3000)
            ->where('billing.history.0.type', 'hosting_activation')
            ->where('billing.history.0.amountMinor', -3000)
            ->has('billing.history', 2));

        $this->postJson(route('billing.activate'), $this->chargeRequest())->assertJsonValidationErrors('billing');
        $this->assertDatabaseCount('billing_entries', 2);
        $this->assertDatabaseCount('hosting_subscriptions', 1);
    }

    public function test_local_seed_funds_only_the_demo_account_and_can_be_rerun(): void
    {
        User::factory()->create();

        $this->seed(BillingDemoSeeder::class);
        $this->seed(BillingDemoSeeder::class);

        $wallet = BillingWallet::query()->sole();
        $this->assertDatabaseHas('users', ['id' => $wallet->user_id, 'email' => 'billing-demo@example.test']);
        $this->assertSame(6000, $wallet->balance_minor);
        $this->assertDatabaseCount('billing_entries', 2);
        $this->assertDatabaseCount('hosting_subscriptions', 0);
    }

    public function test_confirmed_top_up_buys_one_month_only_when_subscription_is_inactive(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->travelTo(CarbonImmutable::parse('2027-01-31 10:00:00 UTC'));

        $topUp = [...$this->chargeRequest(), 'activate_subscription' => '1'];
        $this->post(route('billing.top-up'), $topUp)->assertRedirect(route('billing.show'));
        $this->post(route('billing.top-up'), $topUp)->assertRedirect(route('billing.show'));

        $subscription = HostingSubscription::query()->sole();
        $wallet = BillingWallet::query()->sole();
        $this->assertSame(0, $wallet->balance_minor);
        $this->assertSame('2027-02-28 00:00:00', $subscription->paid_until->toDateTimeString());
        $this->assertTrue($subscription->auto_renews);
        $this->assertDatabaseCount('billing_entries', 2);
        $this->assertDatabaseHas('billing_entries', ['type' => BillingEntryType::TestTopUp->value, 'amount_minor' => 3000]);
        $this->assertDatabaseHas('billing_entries', ['type' => BillingEntryType::HostingActivation->value, 'amount_minor' => -3000]);

        $this->post(route('billing.top-up'), [...$this->chargeRequest(), 'activate_subscription' => '1'])
            ->assertRedirect(route('billing.show'));
        $this->assertSame(3000, $wallet->refresh()->balance_minor);
        $this->assertSame('2027-02-28 00:00:00', $subscription->refresh()->paid_until->toDateTimeString());
        $this->assertDatabaseCount('billing_entries', 3);
    }

    public function test_confirmed_top_up_can_reactivate_an_expired_subscription_before_the_daily_renewal(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-04-02 10:00:00 UTC'));
        $owner = User::factory()->create();
        $wallet = BillingWallet::factory()->create(['user_id' => $owner->id, 'balance_minor' => 3100]);
        $subscription = HostingSubscription::factory()->create([
            'billing_wallet_id' => $wallet->id,
            'price_minor' => 3000,
            'billing_day' => 1,
            'paid_until' => CarbonImmutable::parse('2027-04-01 00:00:00 UTC'),
        ]);

        $this->actingAs($owner)
            ->post(route('billing.top-up'), [...$this->chargeRequest(), 'activate_subscription' => '1'])
            ->assertRedirect(route('billing.show'));
        $this->artisan('billing:renew-hosting')->assertSuccessful();

        $this->assertSame('2027-05-02 00:00:00', $subscription->refresh()->paid_until->toDateTimeString());
        $this->assertSame(2, $subscription->billing_day);
        $this->assertSame(3100, $wallet->refresh()->balance_minor);
        $this->assertDatabaseCount('billing_entries', 2);
        $this->assertDatabaseMissing('billing_entries', ['type' => BillingEntryType::HostingRenewal->value]);
    }

    public function test_renewal_respects_the_billing_day_and_processes_each_period_once(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->travelTo(CarbonImmutable::parse('2027-01-31 10:00:00 UTC'));

        $this->post(route('billing.top-up'), $this->chargeRequest())->assertRedirect();
        $this->post(route('billing.activate'), $this->chargeRequest())->assertRedirect();
        $this->post(route('billing.top-up'), $this->chargeRequest())->assertRedirect();
        $subscription = HostingSubscription::query()->sole();
        $this->assertSame('2027-02-28 00:00:00', $subscription->paid_until->toDateTimeString());
        $this->get(route('billing.show'))->assertInertia(fn (Assert $page): Assert => $page
            ->where('billing.paidUntil', '2027-02-28')
            ->where('billing.firstRenewalDate', '2027-02-28'));

        $this->travelTo(CarbonImmutable::parse('2027-02-27 23:59:59 UTC'));
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->assertDatabaseCount('billing_entries', 3);

        $this->travel(1)->second();
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->assertSame('2027-03-31 00:00:00', $subscription->refresh()->paid_until->toDateTimeString());
        $this->assertSame(0, BillingWallet::query()->sole()->balance_minor);
        $this->assertDatabaseCount('billing_entries', 4);
        $this->assertDatabaseHas('billing_entries', [
            'type' => BillingEntryType::HostingRenewal->value,
            'reference' => '2027-02-28',
            'amount_minor' => -3000,
        ]);

        $this->travelTo($subscription->paid_until);
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->assertFalse($subscription->refresh()->auto_renews);
        $this->assertSame('2027-03-31 00:00:00', $subscription->paid_until->toDateTimeString());
        $this->assertDatabaseCount('billing_entries', 4);
    }

    public function test_late_top_up_does_not_reactivate_a_subscription_that_could_not_renew(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $wallet = BillingWallet::factory()->create(['user_id' => $owner->id, 'balance_minor' => 1000]);
        $subscription = HostingSubscription::factory()->create([
            'billing_wallet_id' => $wallet->id,
            'price_minor' => 3000,
            'paid_until' => now()->startOfDay(),
        ]);
        $expiry = $subscription->paid_until;

        $this->post(route('billing.top-up'), $this->chargeRequest())->assertRedirect();
        $this->artisan('billing:renew-hosting')->assertSuccessful();

        $this->assertFalse($subscription->refresh()->auto_renews);
        $this->assertTrue($subscription->paid_until->equalTo($expiry));
        $this->assertSame(4000, $wallet->refresh()->balance_minor);

        $this->post(route('billing.activate'), [
            ...$this->chargeRequest(),
            'paid_until' => $expiry->toDateString(),
        ])->assertRedirect(route('billing.show'));
        $this->assertSame(1000, $wallet->refresh()->balance_minor);
        $this->assertTrue($subscription->refresh()->auto_renews);
        $this->assertTrue($subscription->isActiveAt(now()->toImmutable()));
        $this->assertDatabaseCount('billing_entries', 2);
    }

    public function test_daily_renewal_only_debits_wallets_with_a_due_subscription_and_auto_renewal(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-04-01 00:00:00 UTC'));
        $dueWallet = BillingWallet::factory()->create(['balance_minor' => 3000]);
        $cancelledWallet = BillingWallet::factory()->create(['balance_minor' => 3000]);
        $upcomingWallet = BillingWallet::factory()->create(['balance_minor' => 3000]);
        $due = HostingSubscription::factory()->create([
            'billing_wallet_id' => $dueWallet->id,
            'price_minor' => 3000,
            'paid_until' => now(),
        ]);
        HostingSubscription::factory()->create([
            'billing_wallet_id' => $cancelledWallet->id,
            'price_minor' => 3000,
            'paid_until' => now(),
            'auto_renews' => false,
        ]);
        HostingSubscription::factory()->create([
            'billing_wallet_id' => $upcomingWallet->id,
            'price_minor' => 3000,
            'paid_until' => now()->addDay(),
        ]);

        $this->artisan('billing:renew-hosting')->assertSuccessful();

        $this->assertSame('2027-05-01 00:00:00', $due->refresh()->paid_until->toDateTimeString());
        $this->assertSame(0, $dueWallet->refresh()->balance_minor);
        $this->assertSame(3000, $cancelledWallet->refresh()->balance_minor);
        $this->assertSame(3000, $upcomingWallet->refresh()->balance_minor);
        $this->assertDatabaseCount('billing_entries', 1);
        $this->assertDatabaseHas('billing_entries', [
            'billing_wallet_id' => $dueWallet->id,
            'type' => BillingEntryType::HostingRenewal->value,
        ]);
    }

    public function test_cancelling_renewal_keeps_the_paid_period_and_the_existing_game(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $wallet = BillingWallet::factory()->create([
            'user_id' => $owner->id,
            'balance_minor' => 3000,
            'trial_used_at' => now(),
        ]);
        $subscription = HostingSubscription::factory()->create(['billing_wallet_id' => $wallet->id, 'price_minor' => 3000]);
        $game = $this->readyGame($owner);

        $this->delete(route('billing.cancel-renewal'))->assertRedirect(route('billing.show'));
        $this->assertFalse($subscription->refresh()->auto_renews);
        $this->post(route('games.start', $game))->assertNoContent();

        $this->travelTo($subscription->paid_until);
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->assertSame(3000, $wallet->refresh()->balance_minor);
        $this->assertDatabaseCount('billing_entries', 0);

        $this->postJson(route('games.start', $this->readyGame($owner)))->assertJsonValidationErrors('billing');

        $activePlayer = User::query()->findOrFail($game->refresh()->active_player_id);
        $this->actingAs($activePlayer)
            ->post(route('games.planning-bundle.store', $game), [
                'homeland' => $game->state->setupPool->planningBundles[0]->homeland->value,
            ])
            ->assertNoContent();
    }

    public function test_lobby_creation_requires_an_active_subscription_or_an_unused_trial(): void
    {
        $owner = User::factory()->create();
        $wallet = BillingWallet::factory()->create(['user_id' => $owner->id]);
        $gameData = ['map_variant' => MapVariant::ThreeToFivePlayers->value];

        $this->actingAs($owner)->get(route('games.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('canCreateLobby', true));
        $this->post(route('games.store'), $gameData)->assertRedirect();
        $this->assertNull($wallet->refresh()->trial_used_at);

        $wallet->update(['trial_used_at' => now()]);
        $subscription = HostingSubscription::factory()->create([
            'billing_wallet_id' => $wallet->id,
            'paid_until' => now()->startOfDay(),
        ]);

        $this->get(route('games.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('canCreateLobby', false));
        $this->postJson(route('games.store'), $gameData)->assertJsonValidationErrors('billing');
        $this->assertDatabaseCount('games', 1);
        $this->assertDatabaseCount('game_players', 1);

        $subscription->update(['paid_until' => now()->startOfDay()->addMonthNoOverflow()]);

        $this->get(route('games.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('canCreateLobby', true));
        $this->post(route('games.store'), $gameData)->assertRedirect();
        $this->assertDatabaseCount('games', 2);
        $this->assertDatabaseCount('billing_entries', 0);
    }

    public function test_trial_is_used_on_successful_start_and_rollback_does_not_grant_another_start(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        config(['auth.admin_user_id' => (string) $owner->id]);
        $this->actingAs($owner)
            ->post(route('games.store'), ['map_variant' => MapVariant::ThreeToFivePlayers->value])
            ->assertRedirect();
        $game = Game::query()->sole();

        $this->postJson(route('games.start', $game))->assertJsonValidationErrors('game');
        $this->assertDatabaseCount('billing_wallets', 0);

        $this->actingAs($guest)->post(route('games.players.store', $game))->assertNoContent();
        $game->players()->update(['is_ready' => true]);
        $this->actingAs($owner)->post(route('games.start', $game))->assertNoContent();

        $wallet = BillingWallet::query()->sole();
        $trialUsedAt = $wallet->trial_used_at;
        $this->assertSame($owner->id, $wallet->user_id);
        $this->assertNotNull($trialUsedAt);
        $this->assertSame(GameStatus::Active, $game->refresh()->status);
        $this->assertSame(1, $game->actions()->where('type', GameActionType::StartGame)->count());

        $secondGame = $this->readyGame($owner);
        $this->get(route('games.show', $secondGame))->assertInertia(fn (Assert $page): Assert => $page
            ->where('game.hostingSubscriptionRequired', true));
        $this->postJson(route('games.start', $secondGame))->assertJsonValidationErrors('billing');
        $this->assertSame(GameStatus::Lobby, $secondGame->refresh()->status);

        $this->delete(route('games.history.latest.destroy', $game))->assertNoContent();
        $this->assertSame(GameStatus::Lobby, $game->refresh()->status);
        $this->get(route('games.show', $game))->assertInertia(fn (Assert $page): Assert => $page
            ->where('game.hostingSubscriptionRequired', true));
        $this->postJson(route('games.start', $game))->assertJsonValidationErrors('billing');
        $this->assertDatabaseCount('billing_entries', 0);

        $this->post(route('billing.top-up'), $this->chargeRequest())->assertRedirect(route('billing.show'));
        $this->post(route('billing.activate'), $this->chargeRequest())->assertRedirect(route('billing.show'));
        $this->post(route('games.start', $game))->assertNoContent();
        $this->assertEquals($trialUsedAt, $wallet->refresh()->trial_used_at);
        $this->assertDatabaseCount('billing_entries', 2);
    }

    public function test_only_the_renewal_command_can_extend_an_expired_subscription(): void
    {
        $owner = User::factory()->create();
        $wallet = BillingWallet::factory()->create([
            'user_id' => $owner->id,
            'balance_minor' => 3500,
            'trial_used_at' => now()->subMonth(),
        ]);
        HostingSubscription::factory()->create([
            'billing_wallet_id' => $wallet->id,
            'price_minor' => 3000,
            'paid_until' => now()->startOfDay(),
        ]);

        $game = $this->readyGame($owner);
        $this->actingAs($owner)->get(route('billing.show'))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('billing.active', false)
                ->where('billing.awaitingRenewal', true));
        $this->actingAs($owner)->postJson(route('games.start', $game))->assertJsonValidationErrors('billing');
        $this->post(route('billing.top-up'), $this->chargeRequest())->assertRedirect(route('billing.show'));
        $this->assertDatabaseMissing('billing_entries', ['type' => BillingEntryType::HostingRenewal->value]);
        $this->assertSame(6500, $wallet->refresh()->balance_minor);

        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->get(route('billing.show'))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('billing.active', true)
                ->where('billing.awaitingRenewal', false));
        $this->post(route('games.start', $game))->assertNoContent();
        $this->assertDatabaseCount('billing_entries', 2);
        $this->assertSame(3500, $wallet->refresh()->balance_minor);
    }

    public function test_an_existing_period_with_a_time_keeps_the_paid_day_and_the_original_billing_day(): void
    {
        $owner = User::factory()->create();
        $wallet = BillingWallet::factory()->create([
            'user_id' => $owner->id,
            'balance_minor' => 3000,
            'trial_used_at' => now()->subMonth(),
        ]);
        $subscription = HostingSubscription::factory()->create([
            'billing_wallet_id' => $wallet->id,
            'price_minor' => 3000,
            'billing_day' => 31,
            'paid_until' => CarbonImmutable::parse('2027-02-28 18:00:00 UTC'),
        ]);

        $this->travelTo(CarbonImmutable::parse('2027-02-28 23:59:59 UTC'));
        $this->assertFalse(BillingWallet::query()->requiresSubscription($owner, null));
        $this->assertTrue(BillingWallet::query()->requiresSubscription($owner, CarbonImmutable::parse('2027-03-01 00:00:00 UTC')));
        $this->actingAs($owner)->get(route('billing.show'))->assertInertia(fn (Assert $page): Assert => $page
            ->where('billing.active', true)
            ->where('billing.paidUntil', '2027-03-01'));
        $this->get(route('games.index'))->assertInertia(fn (Assert $page): Assert => $page->where('canCreateLobby', true));
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->assertDatabaseCount('billing_entries', 0);

        $this->travel(1)->second();
        $this->get(route('games.index'))->assertInertia(fn (Assert $page): Assert => $page->where('canCreateLobby', false));
        $this->artisan('billing:renew-hosting')->assertSuccessful();
        $this->get(route('games.index'))->assertInertia(fn (Assert $page): Assert => $page->where('canCreateLobby', true));
        $this->assertDatabaseHas('billing_entries', [
            'type' => BillingEntryType::HostingRenewal->value,
            'reference' => '2027-03-01',
        ]);
        $this->assertSame('2027-03-31 00:00:00', $subscription->refresh()->paid_until->toDateTimeString());
    }

    /** @return array{amount: int, request_id: string} */
    private function chargeRequest(int $amount = 3000): array
    {
        return ['amount' => $amount, 'request_id' => (string) Str::uuid()];
    }

    private function readyGame(User $owner): Game
    {
        $game = Game::factory()->create();
        GamePlayer::factory()->ready()->create(['game_id' => $game->id, 'seat' => 1, 'user_id' => $owner->id]);
        GamePlayer::factory()->ready()->create(['game_id' => $game->id, 'seat' => 2]);

        return $game;
    }
}
