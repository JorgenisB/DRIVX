<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BellRing,
    CalendarPlus,
    Fuel,
    History,
    House,
    NotebookPen,
    Plus,
    ReceiptText,
    Settings2,
    Wrench,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { cn } from '@/lib/utils';

type NavItem = {
    label: string;
    href: string;
    icon: unknown;
    matches: string[];
};

type ActionItem = {
    title: string;
    description: string;
    href: string;
    icon: unknown;
    accent: string;
};

const page = usePage();

const currentPath = computed(() => new URL(page.url, window.location.origin).pathname);

const navItems: NavItem[] = [
    { label: 'Inicio', href: '/dashboard', icon: House, matches: ['/dashboard'] },
    { label: 'Historial', href: '/history', icon: History, matches: ['/history'] },
    { label: 'Recordatorios', href: '/reminders', icon: BellRing, matches: ['/reminders'] },
    { label: 'Settings', href: '/app-settings', icon: Settings2, matches: ['/app-settings', '/settings'] },
];

const actionItems: ActionItem[] = [
    {
        title: 'Combustible',
        description: 'Registrar una carga y consumo',
        href: '/fuel',
        icon: Fuel,
        accent: 'from-cyan-500/35 to-blue-500/10',
    },
    {
        title: 'Mantenimiento',
        description: 'Guardar servicio o reparación',
        href: '/maintenance',
        icon: Wrench,
        accent: 'from-fuchsia-500/35 to-violet-500/10',
    },
    {
        title: 'Gastos',
        description: 'Añadir seguro, multa o lavado',
        href: '/expenses',
        icon: ReceiptText,
        accent: 'from-rose-500/35 to-pink-500/10',
    },
    {
        title: 'Notas / Eventos',
        description: 'Guardar ideas, incidencias o citas',
        href: '/notes',
        icon: NotebookPen,
        accent: 'from-indigo-500/35 to-sky-500/10',
    },
];

const isActive = (matches: string[]) =>
    matches.some((match) =>
        currentPath.value === match || currentPath.value.startsWith(`${match}/`),
    );
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-0 z-40 flex justify-center pb-4">
        <div class="pointer-events-auto relative w-full max-w-md px-4">
            <Sheet>
                <div class="relative rounded-[2rem] border border-white/8 bg-[linear-gradient(180deg,rgba(26,10,41,0.95),rgba(10,7,21,0.98))] px-3 pb-3 pt-4 shadow-[0_18px_60px_rgba(0,0,0,0.55)] backdrop-blur-xl">
                    <div class="grid grid-cols-5 items-end gap-2 text-center">
                        <Link
                            v-for="item in navItems.slice(0, 2)"
                            :key="item.href"
                            :href="item.href"
                            class="flex flex-col items-center gap-1 rounded-2xl px-2 py-2 transition"
                            :class="isActive(item.matches) ? 'text-[#ff2d7a]' : 'text-white/40 hover:text-white/80'"
                        >
                            <component :is="item.icon" class="size-5" />
                            <span class="text-[0.68rem] font-medium">{{ item.label }}</span>
                        </Link>

                        <SheetTrigger as-child>
                            <button
                                type="button"
                                class="-mt-10 inline-flex size-16 items-center justify-center justify-self-center rounded-full border border-white/10 bg-[linear-gradient(135deg,#ff2d7a,#ff4fa6)] text-white shadow-[0_18px_40px_rgba(255,45,122,0.35)] transition hover:scale-[1.03]"
                            >
                                <Plus class="size-7" />
                                <span class="sr-only">Abrir acciones rápidas</span>
                            </button>
                        </SheetTrigger>

                        <Link
                            v-for="item in navItems.slice(2)"
                            :key="item.href"
                            :href="item.href"
                            class="flex flex-col items-center gap-1 rounded-2xl px-2 py-2 transition"
                            :class="isActive(item.matches) ? 'text-[#ff2d7a]' : 'text-white/40 hover:text-white/80'"
                        >
                            <component :is="item.icon" class="size-5" />
                            <span class="text-[0.68rem] font-medium">{{ item.label }}</span>
                        </Link>
                    </div>
                </div>

                <SheetContent
                    side="bottom"
                    class="mx-auto w-full max-w-md rounded-t-[2rem] border-white/10 bg-[linear-gradient(180deg,rgba(18,6,31,0.98),rgba(7,1,10,0.98))] px-5 pb-8 pt-6 text-white"
                >
                    <SheetHeader class="space-y-2 text-left">
                        <SheetTitle class="text-left text-xl font-semibold text-white">
                            Acciones rápidas
                        </SheetTitle>
                        <SheetDescription class="text-left text-sm text-white/55">
                            Registra combustible, mantenimiento, gastos o notas desde el centro de control flotante.
                        </SheetDescription>
                    </SheetHeader>

                    <div class="mt-6 grid gap-3">
                        <Link
                            v-for="action in actionItems"
                            :key="action.href"
                            :href="action.href"
                            class="group rounded-[1.5rem] border border-white/8 bg-white/[0.03] p-4 transition hover:border-white/14 hover:bg-white/[0.05]"
                        >
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex size-12 items-center justify-center rounded-2xl border border-white/10 bg-gradient-to-br"
                                    :class="action.accent"
                                >
                                    <component :is="action.icon" class="size-5 text-white" />
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-white">{{ action.title }}</p>
                                    <p class="text-sm text-white/50">{{ action.description }}</p>
                                </div>
                                <CalendarPlus class="ml-auto size-4 text-white/30 transition group-hover:text-white/75" />
                            </div>
                        </Link>
                    </div>
                </SheetContent>
            </Sheet>
        </div>
    </div>
</template>