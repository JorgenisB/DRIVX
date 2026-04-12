<script setup lang="ts">
defineProps<{
    eyebrow?: string;
    title: string;
    description: string;
}>();
</script>

<template>
    <div class="space-y-3 px-1">
        <p v-if="eyebrow" class="text-[0.68rem] font-semibold uppercase tracking-[0.3em] text-[#ff7fb2]">
            {{ eyebrow }}
        </p>
        <div class="space-y-1">
            <h1 class="text-[2rem] font-semibold tracking-tight text-white md:text-4xl">
                {{ title }}
            </h1>
            <p class="max-w-2xl text-sm leading-6 text-white/55 md:text-base">
                {{ description }}
            </p>
        </div>
    </div>
</template>