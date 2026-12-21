<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home, login, register, rules } from '@/routes';
import { index as gamesIndex } from '@/routes/games';
import logo from '../../images/logo.png';
</script>

<template>
    <div class="flex min-h-svh flex-col bg-[#161b16] text-[#f4ecd9]">
        <header class="sticky top-0 z-20 border-b border-[#eacb91]/20 bg-[#161b16]">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-5 sm:px-10">
                <Link
                    :href="home()"
                    class="flex items-center gap-3 text-lg font-semibold color-transition hover:text-[#edc780]"
                >
                    <img :src="logo" alt="" width="390" height="512" class="h-8 w-auto shrink-0" />
                    Age of Innovation
                </Link>
                <nav aria-label="Навигация" class="flex flex-wrap items-center justify-end gap-x-5 gap-y-2 text-sm">
                    <Link :href="rules()" class="whitespace-nowrap color-transition hover:text-[#edc780]">
                        Правила игры
                    </Link>
                    <Link
                        v-if="$page.props.auth.user"
                        :href="gamesIndex()"
                        class="color-transition hover:text-[#edc780]"
                        >Игры</Link
                    >
                    <template v-else>
                        <Link :href="login()" class="color-transition hover:text-[#edc780]">Войти</Link>
                        <Link :href="register()" class="color-transition hover:text-[#edc780]">Регистрация</Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex flex-1 flex-col">
            <slot />
        </main>

        <footer class="border-t border-[#eacb91]/20 bg-[#111711]">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-baseline justify-center gap-x-3 gap-y-1.5 px-6 py-6 text-center text-sm sm:px-10"
            >
                <p class="text-[#ded4bf]">Предложения и замечания</p>
                <a
                    href="mailto:kopperphild@gmail.com"
                    class="text-[#edc780] underline underline-offset-4 color-transition hover:text-[#f9dda3]"
                >
                    kopperphild@gmail.com
                </a>
            </div>
        </footer>
    </div>
</template>
