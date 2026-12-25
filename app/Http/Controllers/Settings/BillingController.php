<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Billing\Actions\ActivateHostingSubscriptionAction;
use App\Domain\Billing\Actions\CancelHostingRenewalAction;
use App\Domain\Billing\Actions\TopUpWalletAction;
use App\Domain\Billing\Services\HostingSubscriptionLifecycle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\BillingAmountRequest;
use App\Http\Resources\BillingOverviewResource;
use App\Models\BillingEntry;
use App\Models\BillingWallet;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

final class BillingController extends Controller
{
    public function show(Request $request, HostingSubscriptionLifecycle $subscriptions): Response
    {
        /** @var User $user */
        $user = $request->user();

        $wallet = BillingWallet::query()->overviewFor($user)->first();
        $history = $wallet === null ? null : BillingEntry::query()->paginateHistoryFor($wallet);
        $now = Date::now();

        return Inertia::render('settings/Billing', [
            'billing' => new BillingOverviewResource(
                $wallet,
                $history,
                $subscriptions->isAwaitingRenewal($wallet, $now),
                $now,
            ),
        ]);
    }

    public function topUp(BillingAmountRequest $request, TopUpWalletAction $topUp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $activated = $topUp->execute(
            $user,
            (int) $request->validated('amount'),
            (string) $request->validated('request_id'),
            $request->boolean('activate_subscription'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $activated ? 'Баланс пополнен, подписка организатора подключена.' : 'Тестовый баланс пополнен.',
        ]);

        return to_route('billing.show');
    }

    public function activate(BillingAmountRequest $request, ActivateHostingSubscriptionAction $activate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var string|null $paidUntil */
        $paidUntil = $request->validated('paid_until');
        $activate->execute($user, (int) $request->validated('amount'), (string) $request->validated('request_id'), $paidUntil);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Подписка организатора подключена.']);

        return to_route('billing.show');
    }

    public function cancelRenewal(Request $request, CancelHostingRenewalAction $cancelRenewal): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $cancelRenewal->execute($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Автопродление отключено.']);

        return to_route('billing.show');
    }
}
