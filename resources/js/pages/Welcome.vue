<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ArrowUpRight from '@lucide/vue/dist/esm/icons/arrow-up-right.mjs';
import Bot from '@lucide/vue/dist/esm/icons/bot.mjs';
import Users from '@lucide/vue/dist/esm/icons/users.mjs';
import PublicPanorama from '@/components/PublicPanorama.vue';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { login, register, rules } from '@/routes';
import { index as gamesIndex } from '@/routes/games';
import citiesArtwork from '../../images/landing/cities.webp';
import innovationsArtwork from '../../images/landing/innovations.webp';
import palaceArtwork from '../../images/landing/palace.webp';
import resourcesArtwork from '../../images/landing/resources.webp';
import roundGoalsArtwork from '../../images/landing/round-goals.webp';
import starterKitArtwork from '../../images/landing/starter-kit.webp';
import terrainAtlas from '../../images/terrain_atlas.webp';

defineProps<{ canonicalUrl: string }>();

const gameModes = [
    {
        icon: Users,
        title: 'С другими игроками',
        description:
            'Соберите друзей или присоединитесь к партии в лобби. Играйте вдвоём или за столом до пяти участников.',
    },
    {
        icon: Bot,
        title: 'С ботами',
        description:
            'В лобби с включёнными ботами сыграйте один на один или добавьте их на свободные места за общим столом. Сложность выбирается для каждого бота.',
    },
];

const mechanics = [
    {
        artwork: starterKitArtwork,
        title: 'Выберите стартовый комплект',
        description:
            'В новой партии вас ждут другие сочетания фракций, родных земель и стартовых бонусов. Подберите комплект под свой план развития.',
    },
    {
        artwork: citiesArtwork,
        title: 'Основывайте города',
        description:
            'Улучшайте мастерские и возводите гильдии. Объединяйте соседние здания в города, чтобы получить награды и развить экономику.',
    },
    {
        artwork: palaceArtwork,
        title: 'Выбирайте способности дворца',
        description:
            'Постройте дворец и выберите его способность из доступных в партии. Она может помочь расширить владения, получить книги или развить судоходство.',
    },
    {
        artwork: resourcesArtwork,
        title: 'Управляйте ресурсами',
        description:
            'Решайте, на что потратить монеты, инструменты и силу. Соседство с соперниками может дать силу, но оставляет меньше места для роста.',
    },
    {
        artwork: innovationsArtwork,
        title: 'Открывайте инновации',
        description:
            'Отправляйте учёных развивать знания, осваивайте компетенции и вкладывайте книги в инновации, которые усилят вашу фракцию.',
    },
    {
        artwork: roundGoalsArtwork,
        title: 'Играйте на цели раунда',
        description:
            'Сверяйте свой план с целями каждого из шести раундов. Выбирайте, когда развивать доход, а когда превращать накопленные ресурсы в победные очки.',
    },
];
</script>

<template>
    <PublicLayout>
        <Head title="Age of Innovation — играть онлайн">
            <meta
                head-key="description"
                name="description"
                content="Age of Innovation («Век инноваций») — настольная стратегия во вселенной Terra Mystica («Терра Мистика»). Играйте в браузере с друзьями или ботами."
            />
            <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        </Head>

        <PublicPanorama shade="gradient" class="border-b border-[#eacb91]/20">
            <div
                class="mx-auto flex min-h-[30rem] max-w-7xl flex-col justify-center px-6 py-16 sm:px-10 sm:py-24 lg:min-h-[35rem]"
            >
                <p class="mb-5 text-xs font-semibold tracking-[0.25em] text-[#edc780] uppercase">
                    Настольная стратегия онлайн
                </p>
                <h1 class="text-5xl leading-none font-semibold tracking-tight sm:text-7xl xl:text-8xl">
                    Age of <span class="block text-[#edc780]">Innovation</span>
                </h1>
                <p class="mt-6 max-w-lg text-base leading-relaxed text-[#f4ecd9] sm:text-lg">
                    «Век инноваций» — самостоятельная игра во вселенной
                    <strong class="whitespace-nowrap">Terra Mystica</strong> («Терра Мистика»). Играйте в браузере с
                    друзьями или ботами.
                </p>
                <p class="mt-3 max-w-md text-base leading-relaxed text-[#f4ecd9] sm:text-lg">
                    Возглавьте фракцию и превратите первые мастерские в процветающие города. Меняйте ландшафт и делайте
                    открытия, чтобы опередить соперников.
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                    <Button as-child variant="gold" size="cta">
                        <Link :href="$page.props.auth.user ? gamesIndex() : login()">
                            {{ $page.props.auth.user ? 'Перейти к играм' : 'Начать игру' }}
                            <ArrowUpRight aria-hidden="true" class="size-4" />
                        </Link>
                    </Button>
                    <Link
                        :href="rules()"
                        class="text-sm font-semibold text-[#edc780] underline underline-offset-4 color-transition hover:text-[#f9dda3]"
                    >
                        Правила игры
                    </Link>
                </div>
            </div>
        </PublicPanorama>

        <section
            id="gameplay"
            aria-labelledby="modes-title"
            class="mx-auto w-full max-w-7xl scroll-mt-28 px-6 py-14 sm:px-10 sm:py-20"
        >
            <h2 id="modes-title" class="text-3xl font-semibold tracking-tight sm:text-4xl">С кем сыграем?</h2>
            <ul class="mt-6 grid gap-4 sm:mt-8 md:grid-cols-2">
                <li
                    v-for="mode in gameModes"
                    :key="mode.title"
                    class="flex items-start gap-4 rounded-sm border border-[#eacb91]/20 bg-[#222a21] p-5 color-transition hover:border-[#eacb91]/40 hover:bg-[#293428] sm:gap-6 sm:p-8"
                >
                    <component :is="mode.icon" aria-hidden="true" class="mt-1 size-7 shrink-0 text-[#edc780]" />
                    <div>
                        <h3 class="text-xl font-semibold sm:text-2xl">{{ mode.title }}</h3>
                        <p class="mt-2 max-w-md leading-relaxed text-[#ded4bf]">{{ mode.description }}</p>
                    </div>
                </li>
            </ul>
        </section>

        <section aria-labelledby="mechanics-title" class="border-y border-[#eacb91]/20 bg-[#1b231a]">
            <div class="mx-auto max-w-7xl px-6 py-14 sm:px-10 sm:py-20">
                <h2 id="mechanics-title" class="text-3xl font-semibold tracking-tight sm:text-4xl">
                    Что ждёт в партии
                </h2>
                <article
                    class="mt-6 grid items-center gap-6 rounded-sm border border-[#eacb91]/20 bg-[radial-gradient(ellipse_at_70%_80%,#354437,transparent_72%)] p-5 color-transition hover:border-[#eacb91]/40 hover:bg-[#222b21] sm:mt-8 sm:p-9 md:grid-cols-2"
                >
                    <div>
                        <h3 class="text-2xl font-semibold sm:text-3xl">Перекраивайте карту</h3>
                        <p class="mt-3 max-w-md leading-relaxed text-[#ded4bf]">
                            Преобразуйте соседние земли под свою фракцию, развивайте судоходство и стройте мосты. Новый
                            путь через реку может связать разрозненные поселения или открыть место для мастерской раньше
                            соперника.
                        </p>
                    </div>
                    <img
                        :src="terrainAtlas"
                        alt="Рельефная карта с горами, лесом, пустыней и рекой, через которую перекинуты мосты"
                        width="1024"
                        height="1024"
                        loading="lazy"
                        class="w-full max-w-xs justify-self-center drop-shadow-xl"
                    />
                </article>
                <ul class="mt-6 grid gap-4 sm:mt-8 sm:gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="mechanic in mechanics"
                        :key="mechanic.title"
                        class="overflow-hidden rounded-sm border border-[#eacb91]/20 bg-[#222b21] color-transition hover:border-[#eacb91]/40 hover:bg-[#293428]"
                    >
                        <div
                            class="relative aspect-video bg-[radial-gradient(ellipse_at_50%_52%,#3b4939,transparent_72%)]"
                        >
                            <img
                                :src="mechanic.artwork"
                                alt=""
                                width="512"
                                height="512"
                                loading="lazy"
                                class="absolute inset-0 size-full object-contain p-3 drop-shadow-lg"
                            />
                        </div>
                        <div class="px-5 pt-1 pb-6 sm:px-6">
                            <h3 class="text-xl font-semibold">{{ mechanic.title }}</h3>
                            <p class="mt-2 max-w-md leading-relaxed text-[#ded4bf]">{{ mechanic.description }}</p>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <section
            aria-labelledby="start-title"
            class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-5 px-6 py-12 sm:px-10 sm:py-16"
        >
            <h2 id="start-title" class="text-3xl font-semibold tracking-tight sm:text-4xl">Соберите свою партию</h2>
            <Button as-child variant="gold" size="cta">
                <Link :href="$page.props.auth.user ? gamesIndex() : register()">
                    {{ $page.props.auth.user ? 'Перейти к играм' : 'Создать аккаунт' }}
                    <ArrowUpRight aria-hidden="true" class="size-4" />
                </Link>
            </Button>
        </section>
    </PublicLayout>
</template>
