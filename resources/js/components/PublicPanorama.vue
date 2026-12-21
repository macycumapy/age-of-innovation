<script setup lang="ts">
import landscape from '../../images/background.jpg';

defineProps<{
    shade: 'gradient' | 'uniform';
}>();
</script>

<template>
    <section class="relative isolate overflow-hidden bg-[#151c17]">
        <img
            :src="landscape"
            alt=""
            fetchpriority="high"
            class="absolute inset-0 -z-20 size-full object-cover object-[60%_center]"
        />
        <div
            class="absolute inset-0 -z-10"
            :class="
                shade === 'gradient'
                    ? 'bg-linear-to-r from-[#121811] via-[#121811]/85 to-[#121811]/20'
                    : 'bg-[#121811]/50'
            "
        ></div>
        <slot />
    </section>
</template>
