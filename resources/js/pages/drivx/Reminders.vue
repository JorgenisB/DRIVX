<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { SquarePen } from 'lucide-vue-next';
import EmptyState from '@/components/drivx/EmptyState.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatDistance, reminderBadgeClass, reminderPanelClass, statusLabel } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type ReminderItem = {
    id: number | string;
    kind: 'manual' | 'system';
    title: string;
    description: string | null;
    category: string;
    dueAt: string | null;
    dueOdometer?: number | null;
    status: 'active' | 'upcoming' | 'overdue' | 'completed';
    editHref?: string;
};

type Summary = {
    active: number;
    overdue: number;
    upcomingMaintenance: number;
};

defineProps<{
    filter: string;
    items: ReminderItem[];
    minDueAt: string;
    summary: Summary;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Recordatorios', href: '/reminders' },
];

const filters = [
    { value: 'active', label: 'Activos' },
    { value: 'upcoming', label: 'Próximos' },
    { value: 'overdue', label: 'Vencidos' },
];
</script>

<template>
    <Head title="Recordatorios" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Alertas"
                title="Recordatorios"
                description="Controla el próximo mantenimiento, alertas activas, vencimientos y recordatorios manuales editables."
            />

            <div class="grid gap-3 sm:grid-cols-3">
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Próx. mantenimiento</CardDescription>
                        <CardTitle>{{ summary.upcomingMaintenance }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Alertas activas</CardDescription>
                        <CardTitle>{{ summary.active }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Vencidos</CardDescription>
                        <CardTitle>{{ summary.overdue }}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>Crear recordatorio manual</CardTitle>
                    <CardDescription>Programa tus propios avisos y edítalos debajo cuando cambien.</CardDescription>
                </CardHeader>
                <CardContent>
                    <Form action="/reminders" method="post" class="space-y-4" v-slot="{ errors, processing }">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="title">Título</Label>
                                <Input id="title" name="title" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Renovar seguro" required />
                                <InputError :message="errors.title" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="category">Categoría</Label>
                                <Input id="category" name="category" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Documentación" required />
                                <InputError :message="errors.category" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                                <Label for="due_at">Fecha</Label>
                                <Input id="due_at" name="due_at" type="date" :min="minDueAt" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="errors.due_at" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Descripción</Label>
                            <textarea id="description" name="description" rows="4" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm" placeholder="Detalles del recordatorio, proveedor, contexto o acción esperada..."></textarea>
                            <InputError :message="errors.description" />
                        </div>

                        <button type="submit" class="drivx-button w-full" :disabled="processing">Guardar recordatorio</button>
                    </Form>
                </CardContent>
            </Card>

            <div class="flex gap-2 overflow-x-auto pb-1">
                <Link
                    v-for="item in filters"
                    :key="item.value"
                    :href="`/reminders?filter=${item.value}`"
                    class="rounded-full border px-4 py-2 text-sm font-medium transition"
                    :class="filter === item.value ? 'border-[#ff2d7a]/60 bg-[#ff2d7a]/18 text-white' : 'border-white/8 bg-white/4 text-white/55'"
                >
                    {{ item.label }}
                </Link>
            </div>

            <div class="space-y-3">
                <EmptyState
                    v-if="items.length === 0"
                    title="Sin recordatorios para este filtro"
                    description="Crea uno manual o registra mantenimiento con próxima fecha para que aparezca aquí."
                />

                <Card v-for="item in items" :key="item.id" class="border-white/8" :class="reminderPanelClass(item.status)">
                    <CardContent class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.22em]" :class="reminderBadgeClass(item.status)">
                                        {{ statusLabel(item.status) }}
                                    </span>
                                    <span class="text-xs text-white/40">{{ item.kind === 'system' ? 'Automático' : 'Manual' }}</span>
                                </div>
                                <p class="mt-2 text-base font-semibold text-white">{{ item.title }}</p>
                                <p class="text-sm text-white/50">{{ item.category === 'maintenance' ? 'Mantenimiento' : item.category }}</p>
                            </div>
                            <div class="flex items-start gap-3">
                                <div class="text-right text-sm font-medium text-white">
                                    <p>{{ formatDate(item.dueAt) }}</p>
                                    <p v-if="item.dueOdometer" class="text-white/50">{{ formatDistance(item.dueOdometer) }}</p>
                                </div>
                                <Link
                                    v-if="item.kind === 'manual' && item.editHref"
                                    :href="item.editHref"
                                    class="inline-flex size-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04] text-white/65 transition hover:border-white/20 hover:text-white"
                                >
                                    <SquarePen class="size-4" />
                                </Link>
                            </div>
                        </div>
                        <p v-if="item.description" class="text-sm leading-6 text-white/55">{{ item.description }}</p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>