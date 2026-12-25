<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    title: string;
    description: string;
    canonicalUrl: string;
    documentHtml: string;
}>();
</script>

<template>
    <PublicLayout>
        <Head :title="title">
            <meta head-key="description" name="description" :content="description" />
            <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        </Head>

        <article class="mx-auto w-full max-w-3xl px-6 py-12 sm:px-10 sm:py-20">
            <h1 class="text-3xl leading-tight font-semibold sm:text-5xl">{{ title }}</h1>
            <div class="legal-document mt-8 overflow-x-auto leading-relaxed text-[#ded4bf]" v-html="documentHtml" />
        </article>
    </PublicLayout>
</template>

<style scoped>
.legal-document :deep(h2) {
    margin: 2rem 0 0.75rem;
    color: #f4ecd9;
    font-size: 1.25rem;
    font-weight: 600;
}

.legal-document :deep(h2:first-child) {
    margin-top: 0;
}

.legal-document :deep(p + p) {
    margin-top: 0.75rem;
}

.legal-document :deep(table) {
    width: 100%;
    border-collapse: collapse;
}

.legal-document :deep(th),
.legal-document :deep(td) {
    padding: 0.625rem;
    border: 1px solid #eacb9133;
    text-align: left;
    vertical-align: top;
}
</style>
