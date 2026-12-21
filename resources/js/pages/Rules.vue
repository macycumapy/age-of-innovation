<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { register } from '@/routes';
import { index as gamesIndex } from '@/routes/games';

defineProps<{ canonicalUrl: string }>();
</script>

<template>
    <PublicLayout>
        <Head title="Правила игры «Age of Innovation»">
            <meta
                head-key="description"
                name="description"
                content="Краткие правила Age of Innovation на русском. Узнайте, как подготовиться к первому ходу, заработать победные очки и создать партию с друзьями или ботом."
            />
            <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        </Head>

        <article class="mx-auto w-full max-w-3xl px-6 py-12 text-[#ded4bf] sm:px-10 sm:py-20">
            <h1 class="text-4xl leading-tight font-semibold text-[#f4ecd9] sm:text-5xl">Правила Age of Innovation</h1>
            <p class="mt-5 text-lg leading-relaxed">
                В «Веке инноваций» вы развиваете фракцию в мире Terra Mystica. Преобразуйте местность, стройте города и
                развивайте знания. Победит тот, кто наберёт больше всего победных очков за шесть раундов с учётом
                итогового подсчёта.
            </p>

            <div class="mt-10 grid gap-8 border-y border-[#eacb91]/20 py-8">
                <section class="grid gap-3">
                    <h2 class="text-2xl font-semibold text-[#f4ecd9]">Подготовка к партии</h2>
                    <p class="leading-relaxed">
                        Выберите стартовый комплект из фракции, родной местности и бонуса раунда. Разместите стартовые
                        мастерские на клетках своей местности. Посмотрите на цели первых раундов, чтобы решить, где
                        расширяться и какие здания улучшать.
                    </p>
                </section>

                <section class="grid gap-3">
                    <h2 class="text-2xl font-semibold text-[#f4ecd9]">Что делать в первый ход</h2>
                    <p class="leading-relaxed">
                        В начале раунда вы получаете доход. За ход можно выполнить одно основное действие. Например,
                        выберите свободную клетку в пределах досягаемости, при необходимости преобразуйте её под свою
                        местность и постройте мастерскую. Строительство новых мастерских увеличивает будущий доход.
                    </p>
                    <p class="leading-relaxed">
                        Вместо строительства можно улучшить здание, отправить учёного развивать дисциплину или выбрать
                        другое доступное действие. Проверьте, сколько ресурсов уйдёт, и подтвердите ход. После паса вы
                        вернётесь в игру в следующем раунде.
                    </p>
                </section>

                <section class="grid gap-3">
                    <h2 class="text-2xl font-semibold text-[#f4ecd9]">Как начать игру с друзьями или ботом</h2>
                    <ol class="grid list-decimal gap-2 pl-6 leading-relaxed">
                        <li>Войдите в аккаунт. В разделе «Игры» выберите «Новая игра».</li>
                        <li>
                            Попросите друзей присоединиться к партии. Если в лобби доступны боты, выберите «Добавить
                            бота» и укажите сложность.
                        </li>
                        <li>Нажмите «Я готов». Когда все участники готовы, создатель партии нажимает «Начать игру».</li>
                    </ol>
                </section>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                <Button as-child variant="gold" size="cta">
                    <Link :href="$page.props.auth.user ? gamesIndex() : register()">
                        {{ $page.props.auth.user ? 'Перейти к играм' : 'Создать аккаунт' }}
                    </Link>
                </Button>
                <a
                    href="https://www.feuerland-spiele.de/en/games/age-of-innovation"
                    class="text-sm text-[#edc780] underline underline-offset-4 color-transition hover:text-[#f9dda3]"
                >
                    Полные правила на сайте издателя
                </a>
            </div>
        </article>
    </PublicLayout>
</template>
