<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import EmptyState from '@/components/drivx/EmptyState.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatCurrency, formatDate } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type FilterState = {
    type: string;
};

type HistoryItem = {
    id: string;
    type: string;
    label: string;
    title: string;
    vehicle: string | null;
    date: string | null;
    amount: number | null;
    meta: string | null;
};

defineProps<{
    filters: FilterState;
    currentVehicleName: string | null;
    items: HistoryItem[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Historial', href: '/history' },
];

const typeOptions = [
    { value: 'all', label: 'Todo' },
    { value: 'fuel', label: 'Combustible' },
    { value: 'maintenance', label: 'Mantenimiento' },
    { value: 'expense', label: 'Gastos' },
    { value: 'note', label: 'Notas/Eventos' },
];
</script>

<template>
    <Head title="Historial" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Historial"
                title="Historial completo"
                description="Consulta toda la actividad del vehículo actual y filtra por tipo para revisar la trazabilidad completa."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>Filtros</CardTitle>
                    <CardDescription>Filtra por categoría dentro del vehículo actual.</CardDescription>
                </CardHeader>
                <CardContent>
                    <Form action="/history" method="get" class="space-y-4">
                        <div class="space-y-3">
                            <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.03] px-4 py-3 text-sm text-white/60">
                                Vehículo actual: <span class="font-medium text-white">{{ currentVehicleName || 'Sin vehículo configurado' }}</span>
                            </div>
                            <select name="type" class="drivx-input h-11 rounded-2xl px-4 text-sm">
                                <option
                                    v-for="option in typeOptions"
                                    :key="option.value"
                                    :value="option.value"
                                    :selected="option.value === filters.type"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <button type="submit" class="drivx-button w-full">Aplicar filtros</button>
                    </Form>
                </CardContent>
            </Card>

            <div class="space-y-3">
                <EmptyState
                    v-if="items.length === 0"
                    title="No hay movimientos con esos filtros"
                    description="Prueba con otro tipo o registra nueva actividad desde el botón central flotante."
                />

                <Card v-for="item in items" :key="item.id" class="drivx-surface border-white/8">
                    <CardContent class="flex items-start justify-between gap-4 p-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-white/8 px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-white/55">
                                    {{ item.label }}
                                </span>
                                <span class="text-xs text-white/35">{{ formatDate(item.date) }}</span>
                            </div>
                            <p class="truncate text-base font-semibold text-white">{{ item.title }}</p>
                            <p class="text-sm text-white/55">{{ item.vehicle || 'Sin vehículo' }}</p>
                            <p v-if="item.meta" class="text-sm leading-6 text-white/45">{{ item.meta }}</p>
                        </div>

                        <div v-if="item.amount !== null" class="shrink-0 text-right">
                            <p class="text-sm font-semibold text-white">{{ formatCurrency(item.amount) }}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>