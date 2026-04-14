<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <img
        src="/DRIVXICON.png"
        alt="DRIVX"
        v-bind="$attrs"
        :class="className"
    />
</template>
