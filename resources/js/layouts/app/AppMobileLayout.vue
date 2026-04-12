<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MobileBottomNav from '@/components/drivx/MobileBottomNav.vue';
import AppLogo from '@/components/AppLogo.vue';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();

const currentTitle = computed(() => {
    const lastBreadcrumb = props.breadcrumbs.at(-1)?.title;

    if (lastBreadcrumb) {
        return lastBreadcrumb;
    }

    return typeof page.props.name === 'string' ? page.props.name : 'DRIVX';
});
</script>

<template>
    <div class="min-h-screen bg-[#05010a] text-white">
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute inset-x-0 top-[-18rem] h-[32rem] rounded-full bg-[radial-gradient(circle,_rgba(255,45,122,0.24),_transparent_62%)] blur-3xl"></div>
            <div class="absolute right-[-6rem] top-[8rem] h-[18rem] w-[18rem] rounded-full bg-[radial-gradient(circle,_rgba(98,69,255,0.22),_transparent_65%)] blur-3xl"></div>
            <div class="absolute bottom-[-10rem] left-[-4rem] h-[20rem] w-[20rem] rounded-full bg-[radial-gradient(circle,_rgba(59,130,246,0.18),_transparent_65%)] blur-3xl"></div>
        </div>

        <div class="relative mx-auto flex min-h-screen w-full max-w-md flex-col">
            <header class="sticky top-0 z-30 border-b border-white/6 bg-[#05010a]/75 backdrop-blur-xl">
                <div class="flex items-center justify-between gap-4 px-5 pb-4 pt-5">
                    <Link href="/dashboard" class="min-w-0">
                        <AppLogo />
                    </Link>

                    <div class="min-w-0 text-right">
                        <p class="text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-white/45">
                            Garage DRIVX
                        </p>
                        <h1 class="truncate text-lg font-semibold tracking-tight text-white">
                            {{ currentTitle }}
                        </h1>
                    </div>
                </div>
            </header>

            <main class="relative flex-1 pb-32">
                <slot />
            </main>

            <MobileBottomNav />
        </div>
    </div>
</template>