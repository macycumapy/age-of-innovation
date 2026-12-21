import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { withFilter } from 'rolldown/filter';
import { defineConfig } from 'vite';

export default defineConfig(({ isSsrBuild }) => ({
    // The deployment ships a self-contained SSR bundle. Vite loads Vue through Node in development.
    ssr: isSsrBuild ? { noExternal: true } : { external: ['vue'] },
    server: {
        watch: {
            ignored: ['**/storage/**'],
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        withFilter(inertia(), {
            transform: {
                code: 'InertiaApp',
            },
        }),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
    ],
}));
