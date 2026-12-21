<script setup lang="ts">
import { shallowRef } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import { Toaster } from '@/components/ui/sonner';
import { provideGameChatControls } from '@/composables/useGameChatControls';
import type { GameChatControls } from '@/composables/useGameChatControls';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    backgroundImage?: string;
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

provideGameChatControls({ activeChat: shallowRef<GameChatControls | null>(null) });
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <div id="right-sidebar-portal" class="contents"></div>
        <AppContent
            variant="sidebar"
            class="isolate min-w-0 overflow-x-clip bg-cover bg-fixed bg-center bg-no-repeat max-lg:landscape:bg-scroll"
            :style="backgroundImage ? { backgroundImage: `url(${backgroundImage})` } : undefined"
        >
            <div v-if="backgroundImage" class="absolute inset-0 -z-10 bg-background opacity-10" aria-hidden="true" />
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
