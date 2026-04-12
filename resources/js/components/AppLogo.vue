<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex aspect-square size-9 items-center justify-center rounded-2xl border border-white/10 bg-[linear-gradient(135deg,#ff2d7a,#8034ff)] text-white shadow-[0_10px_25px_rgba(255,45,122,0.3)]"
    >
        <AppLogoIcon class="size-5 fill-current text-white" />
    </div>
    <div class="ml-2 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold text-white">DRIVX</span>
        <span class="truncate text-[0.65rem] uppercase tracking-[0.24em] text-white/35">Hybrid Mobile</span>
    </div>
</template>
