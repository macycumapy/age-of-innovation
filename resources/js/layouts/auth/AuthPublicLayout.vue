<script setup lang="ts">
import PublicPanorama from '@/components/PublicPanorama.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <PublicLayout>
        <PublicPanorama shade="uniform" class="flex flex-1 items-center justify-center px-6 py-10 sm:px-10">
            <div
                class="auth-card dark w-full max-w-md rounded-lg border border-[#eacb91]/30 bg-[#19211b]/95 p-6 text-foreground shadow-2xl backdrop-blur-sm sm:p-8 [&_:is(a,button,input)]:color-transition"
            >
                <div class="mb-6 space-y-2">
                    <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
                    <p class="text-sm text-muted-foreground">{{ description }}</p>
                </div>
                <slot />
            </div>
        </PublicPanorama>
    </PublicLayout>
</template>

<style scoped>
.auth-card {
    --input: #5a6559;
    --primary: #edc780;
    --primary-foreground: #222015;
    --ring: #edc780;
}

@media (hover: hover) {
    .auth-card :deep(:is(input, [data-slot='checkbox']):enabled:hover:not(:focus-visible)) {
        border-color: #899583;
    }
}
</style>
