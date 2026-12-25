<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home, login, offer, pricing, privacy, rules } from '@/routes';
import { index as gamesIndex } from '@/routes/games';
import logo from '../../images/logo.png';
</script>

<template>
    <div class="flex min-h-svh flex-col bg-[#161b16] text-[#f4ecd9]">
        <header class="sticky top-0 z-20 border-b border-[#eacb91]/20 bg-[#161b16]">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-6 py-5 sm:px-10"
            >
                <Link
                    :href="home()"
                    class="flex items-center gap-3 text-lg font-semibold color-transition hover:text-[#edc780]"
                >
                    <img :src="logo" alt="" width="390" height="512" class="h-8 w-auto shrink-0" />
                    Age of Innovation
                </Link>
                <nav aria-label="Навигация" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                    <Link :href="rules()" class="whitespace-nowrap color-transition hover:text-[#edc780]">
                        Правила игры
                    </Link>
                    <Link :href="pricing()" class="color-transition hover:text-[#edc780]">Тариф</Link>
                    <Link
                        v-if="$page.props.auth.user"
                        :href="gamesIndex()"
                        class="color-transition hover:text-[#edc780]"
                        >Игры</Link
                    >
                    <Link v-else :href="login()" class="color-transition hover:text-[#edc780]">Войти</Link>
                </nav>
            </div>
        </header>

        <main class="flex flex-1 flex-col">
            <slot />
        </main>

        <footer class="border-t border-[#eacb91]/20 bg-[#111711]">
            <div
                class="mx-auto flex max-w-7xl flex-col items-start gap-x-8 gap-y-4 px-6 py-6 text-sm sm:flex-row sm:flex-wrap sm:justify-center sm:px-10"
            >
                <div v-if="$page.props.publicSite.seller" class="grid gap-1 text-[#ded4bf]">
                    <p>Самозанятый {{ $page.props.publicSite.seller.name }}</p>
                    <p>ИНН {{ $page.props.publicSite.seller.inn }} · {{ $page.props.publicSite.seller.city }}</p>
                </div>

                <div class="flex flex-wrap gap-x-3 gap-y-1">
                    <span class="text-[#ded4bf]">Поддержка</span>
                    <a
                        :href="`mailto:${$page.props.publicSite.supportEmail}`"
                        class="text-[#edc780] underline underline-offset-4 color-transition hover:text-[#f9dda3]"
                    >
                        {{ $page.props.publicSite.supportEmail }}
                    </a>
                    <a
                        v-if="$page.props.publicSite.seller"
                        :href="`tel:${$page.props.publicSite.seller.phone}`"
                        class="text-[#edc780] underline underline-offset-4 color-transition hover:text-[#f9dda3]"
                    >
                        {{ $page.props.publicSite.seller.phone }}
                    </a>
                </div>

                <nav v-if="$page.props.publicSite.seller" aria-label="Документы" class="flex flex-wrap gap-x-4 gap-y-1">
                    <Link :href="offer()" class="text-[#edc780] underline underline-offset-4">Оферта</Link>
                    <Link :href="privacy()" class="text-[#edc780] underline underline-offset-4">
                        Политика обработки персональных данных
                    </Link>
                </nav>
            </div>
        </footer>
    </div>
</template>
