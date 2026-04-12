<script setup lang="ts">
defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <div class="rounded-[1.75rem] border border-dashed border-white/10 bg-white/[0.03] p-8 text-center shadow-[0_12px_30px_rgba(0,0,0,0.25)] backdrop-blur-sm">
        <h3 class="text-lg font-semibold text-white">{{ title }}</h3>
        <p class="mt-2 text-sm leading-6 text-white/50">{{ description }}</p>
        <div v-if="$slots.default" class="mt-5 flex justify-center">
            <slot />
        </div>
    </div>
</template>