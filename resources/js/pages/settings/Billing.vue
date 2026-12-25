<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { offer } from '@/routes';
import { activate, cancelRenewal, show, topUp } from '@/routes/billing';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Баланс и подписка', href: show() }],
    },
});

const entryLabels = {
    test_top_up: 'Тестовое пополнение',
    hosting_activation: 'Подключение подписки',
    hosting_renewal: 'Продление подписки',
};

const props = defineProps<{
    billing: {
        currency: string;
        priceMinor: number;
        balanceMinor: number;
        trialUsed: boolean;
        paidUntil: string | null;
        active: boolean;
        awaitingRenewal: boolean;
        autoRenews: boolean;
        renewalPriceMinor: number | null;
        firstRenewalDate: string;
        topUpRequestId: string;
        activationRequestId: string;
        history: {
            id: number;
            type: keyof typeof entryLabels;
            amountMinor: number;
            createdAt: string;
        }[];
        previousPage: number | null;
        nextPage: number | null;
    };
}>();

const confirmingActivation = ref(false);
const confirmingTopUp = ref(false);

const currency = computed(
    () => new Intl.NumberFormat('ru-RU', { style: 'currency', currency: props.billing.currency }),
);
const dateTime = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeStyle: 'short' });
const calendarDate = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeZone: 'UTC' });

const amount = (minor: number): string => currency.value.format(minor / 100);
const formatDate = (date: string): string => dateTime.format(new Date(date));
const formatCalendarDate = (date: string): string => calendarDate.format(new Date(date));
</script>

<template>
    <section class="space-y-6">
        <Head title="Баланс и подписка" />
        <Heading
            variant="small"
            title="Баланс и подписка"
            description="Пополняйте тестовый баланс и оплачивайте с него подписку организатора."
        />

        <Card>
            <CardHeader>
                <CardTitle>Доступно на балансе</CardTitle>
                <CardDescription class="text-2xl font-semibold text-foreground">{{
                    amount(billing.balanceMinor)
                }}</CardDescription>
            </CardHeader>
            <CardContent>
                <Dialog v-if="!billing.active" v-model:open="confirmingTopUp">
                    <DialogTrigger as-child>
                        <Button type="button" variant="outline">Пополнить и подключить</Button>
                    </DialogTrigger>
                    <DialogContent class="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Пополнение и подключение подписки</DialogTitle>
                            <DialogDescription>
                                На тестовый баланс поступит {{ amount(billing.priceMinor) }}. Эта сумма сразу оплатит
                                месяц подписки. Следующее списание запланировано на
                                {{ formatCalendarDate(billing.firstRenewalDate) }}. Подписка продлевается раз в месяц
                                при достаточном балансе. Автопродление можно отключить в настройках.
                                <Link
                                    v-if="$page.props.publicSite.seller"
                                    :href="offer()"
                                    class="underline underline-offset-4"
                                >
                                    Условия оплаты и возврата
                                </Link>
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            v-bind="topUp.form()"
                            v-slot="{ errors, processing }"
                            error-bag="billingTopUp"
                            class="space-y-4"
                            @success="confirmingTopUp = false"
                        >
                            <input type="hidden" name="request_id" :value="billing.topUpRequestId" />
                            <input type="hidden" name="amount" :value="billing.priceMinor" />
                            <input type="hidden" name="activate_subscription" value="1" />
                            <InputError
                                :message="
                                    errors.billing || errors.amount || errors.request_id || errors.activate_subscription
                                "
                            />
                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button type="button" variant="outline" :disabled="processing">Отмена</Button>
                                </DialogClose>
                                <Button type="submit" :disabled="processing">Подтвердить</Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
                <Form
                    v-else
                    v-bind="topUp.form()"
                    v-slot="{ errors, processing }"
                    error-bag="billingTopUp"
                    class="grid justify-items-start gap-2"
                >
                    <input type="hidden" name="request_id" :value="billing.topUpRequestId" />
                    <input type="hidden" name="amount" :value="billing.priceMinor" />
                    <Button type="submit" variant="outline" :disabled="processing"
                        >Пополнить на {{ amount(billing.priceMinor) }}</Button
                    >
                    <InputError :message="errors.billing || errors.amount || errors.request_id" />
                    <Link
                        v-if="$page.props.publicSite.seller"
                        :href="offer()"
                        class="text-sm text-muted-foreground underline underline-offset-4"
                    >
                        Условия оплаты и возврата
                    </Link>
                </Form>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Подписка организатора</CardTitle>
                <CardDescription>Открывает запуск новых партий. Участие в чужих партиях бесплатно.</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <dl class="grid gap-2 text-sm">
                    <div v-if="billing.paidUntil && billing.active" class="flex flex-wrap justify-between gap-2">
                        <dt class="text-muted-foreground">Подписка оплачена до</dt>
                        <dd>{{ formatCalendarDate(billing.paidUntil) }}</dd>
                    </div>
                    <div v-if="billing.active && billing.autoRenews" class="flex flex-wrap justify-between gap-2">
                        <dt class="text-muted-foreground">Следующее списание</dt>
                        <dd>{{ amount(billing.renewalPriceMinor ?? billing.priceMinor) }}</dd>
                    </div>
                    <div
                        v-if="!billing.active && !billing.awaitingRenewal"
                        class="flex flex-wrap justify-between gap-2"
                    >
                        <dt class="text-muted-foreground">Стоимость месяца</dt>
                        <dd>{{ amount(billing.priceMinor) }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2">
                        <dt class="text-muted-foreground">Пробная партия</dt>
                        <dd>{{ billing.trialUsed ? 'Использована' : 'Доступна' }}</dd>
                    </div>
                </dl>

                <p v-if="billing.awaitingRenewal" class="text-sm text-muted-foreground">
                    Подписка ожидает автоматического продления.
                </p>
                <p v-else-if="billing.active && !billing.autoRenews" class="text-sm text-muted-foreground">
                    Автопродление отключено. До окончания оплаченного периода можно запускать новые партии.
                </p>
                <p v-else-if="billing.paidUntil && !billing.active" class="text-sm text-muted-foreground">
                    Срок подписки истёк. Начатые партии можно доиграть.
                </p>

                <Form v-if="billing.autoRenews" v-bind="cancelRenewal.form()" v-slot="{ processing }">
                    <Button type="submit" variant="outline" :disabled="processing">Отключить автопродление</Button>
                </Form>

                <Dialog v-if="!billing.active && !billing.awaitingRenewal" v-model:open="confirmingActivation">
                    <DialogTrigger as-child>
                        <Button :disabled="billing.balanceMinor < billing.priceMinor">
                            {{ billing.paidUntil ? 'Возобновить подписку' : 'Подключить подписку' }}
                        </Button>
                    </DialogTrigger>
                    <p v-if="billing.balanceMinor < billing.priceMinor" class="text-sm text-muted-foreground">
                        Пополните баланс, чтобы оплатить месяц подписки.
                    </p>
                    <DialogContent class="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Подтвердите оплату подписки</DialogTitle>
                            <DialogDescription>
                                Сегодня спишется {{ amount(billing.priceMinor) }}. Следующее списание запланировано на
                                {{ formatCalendarDate(billing.firstRenewalDate) }}. Подписка продлевается раз в месяц
                                при достаточном балансе. Автопродление можно отключить в настройках.
                                <Link
                                    v-if="$page.props.publicSite.seller"
                                    :href="offer()"
                                    class="underline underline-offset-4"
                                >
                                    Условия оплаты и возврата
                                </Link>
                            </DialogDescription>
                        </DialogHeader>

                        <Form
                            v-bind="activate.form()"
                            v-slot="{ errors, processing }"
                            error-bag="billingActivation"
                            class="space-y-4"
                            @success="confirmingActivation = false"
                        >
                            <input type="hidden" name="request_id" :value="billing.activationRequestId" />
                            <input type="hidden" name="amount" :value="billing.priceMinor" />
                            <input
                                v-if="billing.paidUntil"
                                type="hidden"
                                name="paid_until"
                                :value="billing.paidUntil"
                            />
                            <InputError
                                :message="errors.billing || errors.amount || errors.request_id || errors.paid_until"
                            />
                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button type="button" variant="outline" :disabled="processing">Отмена</Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    :disabled="processing || billing.balanceMinor < billing.priceMinor"
                                >
                                    Оплатить {{ amount(billing.priceMinor) }}
                                </Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>История операций</CardTitle>
            </CardHeader>
            <CardContent>
                <p v-if="billing.history.length === 0" class="text-sm text-muted-foreground">Операций пока нет.</p>
                <ul v-else class="divide-y">
                    <li
                        v-for="entry in billing.history"
                        :key="entry.id"
                        class="flex items-baseline justify-between gap-3 py-3"
                    >
                        <div>
                            <p class="text-sm font-medium">{{ entryLabels[entry.type] }}</p>
                            <time :datetime="entry.createdAt" class="text-xs text-muted-foreground">{{
                                formatDate(entry.createdAt)
                            }}</time>
                        </div>
                        <span class="shrink-0 text-sm tabular-nums">
                            {{ entry.amountMinor > 0 ? '+' : '' }}{{ amount(entry.amountMinor) }}
                        </span>
                    </li>
                </ul>
                <nav
                    v-if="billing.previousPage !== null || billing.nextPage !== null"
                    aria-label="История операций"
                    class="mt-4 flex gap-2"
                >
                    <Button v-if="billing.previousPage !== null" as-child variant="outline" size="sm">
                        <Link :href="show({ query: { page: billing.previousPage } })">Назад</Link>
                    </Button>
                    <Button v-if="billing.nextPage !== null" as-child variant="outline" size="sm">
                        <Link :href="show({ query: { page: billing.nextPage } })">Далее</Link>
                    </Button>
                </nav>
            </CardContent>
        </Card>
    </section>
</template>
