<script setup lang="ts">
import { CarFront } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

defineProps<{
    src?: string | null;
    alt?: string;
    class?: string;
}>();
</script>

<template>
    <div
        :class="cn('shrink-0 overflow-hidden rounded-[1.75rem] border border-white/10 bg-[linear-gradient(135deg,rgba(255,45,122,0.18),rgba(91,33,182,0.18),rgba(15,23,42,0.92))]', $props.class)"
    >
        <img
            v-if="src"
            :src="src"
            :alt="alt || 'Vehículo'"
            class="h-full w-full object-cover"
        />
        <div v-else class="flex h-full w-full items-center justify-center bg-[radial-gradient(circle_at_top,rgba(255,45,122,0.2),transparent_60%)]">
            <CarFront class="size-12 text-white/65" />
        </div>
    </div>
</template>