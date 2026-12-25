<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { offer, register } from '@/routes';
import { show as showBilling } from '@/routes/billing';

const props = defineProps<{
    canonicalUrl: string;
    priceMinor: number;
    currency: string;
}>();

const price = computed(() =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: props.currency }).format(props.priceMinor / 100),
);
</script>

<template>
    <PublicLayout>
        <Head title="Тариф">
            <meta
                head-key="description"
                name="description"
                content="Стоимость подписки организатора Age of Innovation, условия пробной партии и ежемесячного продления."
            />
            <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        </Head>

        <article class="mx-auto w-full max-w-3xl px-6 py-12 sm:px-10 sm:py-20">
            <h1 class="text-4xl leading-tight font-semibold sm:text-5xl">Тариф</h1>

            <section
                aria-labelledby="hosting-plan"
                class="mt-8 space-y-6 rounded-lg border border-[#eacb91]/20 bg-[#19211b] p-6 sm:p-8"
            >
                <div class="space-y-2">
                    <h2 id="hosting-plan" class="text-2xl font-semibold">Подписка организатора</h2>
                    <p class="leading-relaxed text-[#ded4bf]">
                        Создавайте лобби и запускайте новые партии с друзьями или ботами.
                    </p>
                </div>

                <p>
                    <strong class="text-4xl font-semibold text-[#edc780]">{{ price }}</strong>
                    <span class="text-[#ded4bf]">в месяц</span>
                </p>

                <ul class="grid list-disc gap-2 pl-5 leading-relaxed text-[#ded4bf]">
                    <li>Один пробный запуск на аккаунт и бесплатное участие в чужих партиях.</li>
                    <li>Подписка активируется после оплаты месяца с баланса в личном кабинете.</li>
                    <li>При включённом автопродлении стоимость месяца списывается с баланса в дату продления.</li>
                    <li>Автопродление можно отключить в настройках. Доступ действует до конца оплаченного периода.</li>
                </ul>

                <div class="flex flex-wrap items-center gap-4">
                    <Button as-child variant="gold">
                        <Link :href="$page.props.auth.user ? showBilling() : register()">
                            {{ $page.props.auth.user ? 'Открыть баланс' : 'Создать аккаунт' }}
                        </Link>
                    </Button>
                    <Link
                        v-if="$page.props.publicSite.seller"
                        :href="offer()"
                        class="text-sm text-[#edc780] underline underline-offset-4"
                    >
                        Условия оплаты и возврата
                    </Link>
                </div>
            </section>
        </article>
    </PublicLayout>
</template>
