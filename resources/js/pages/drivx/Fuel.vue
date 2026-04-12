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
import { formatCurrency, formatDate, formatDistance, formatVolume } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type VehicleOption = {
    id: number;
    name: string;
    preferred_currency: string;
    preferred_volume_unit: string;
};

type FuelEntry = {
    id: number;
    vehicleId: number;
    vehicle: string;
    occurredAt: string;
    odometer: number;
    volume: number;
    totalCost: number;
    pricePerUnit: number;
    stationName: string | null;
    notes: string | null;
    editHref: string;
};

const props = defineProps<{
    vehicle: VehicleOption | null;
    monthLabel: string;
    summary: {
        entries: number;
        totalVolume: number;
        totalCost: number;
    };
    entries: FuelEntry[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Combustible', href: '/fuel' },
];

</script>

<template>
    <Head title="Combustible" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Combustible"
                title="Combustible"
                description="Registra solo lo esencial: galones, coste total, fecha, odómetro, estación y nota."
            />

            <div class="grid gap-4 md:grid-cols-3">
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Entradas de {{ monthLabel }}</CardDescription>
                        <CardTitle>{{ summary.entries }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Volumen de {{ monthLabel }}</CardDescription>
                        <CardTitle>{{ formatVolume(summary.totalVolume, vehicle?.preferred_volume_unit || 'gal') }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Gasto de {{ monthLabel }}</CardDescription>
                        <CardTitle>{{ formatCurrency(summary.totalCost, vehicle?.preferred_currency || 'DOP') }}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardTitle>Nuevo repostaje</CardTitle>
                        <CardDescription>
                            Guarda galones, coste y odómetro. El odómetro del vehículo se actualizará si este registro es más reciente.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="!vehicle"
                            title="Primero crea tu vehículo"
                            description="Necesitas configurar tu vehículo antes de registrar combustible."
                        />
                        <Form action="/fuel" method="post" class="space-y-4" :reset-on-success="['occurred_at', 'odometer', 'volume', 'total_cost', 'station_name', 'notes']" v-slot="{ errors, processing }">
                            <fieldset :disabled="!vehicle || processing" class="space-y-4">
                                <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.04] px-4 py-3 text-sm text-white/60">
                                    Vehículo activo: <span class="font-semibold text-white">{{ vehicle?.name || 'No configurado' }}</span>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="occurred_at">Fecha</Label>
                                        <Input id="occurred_at" name="occurred_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                        <InputError :message="errors.occurred_at" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="odometer">Odómetro</Label>
                                        <Input id="odometer" name="odometer" type="number" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                        <InputError :message="errors.odometer" />
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="volume">Cantidad</Label>
                                        <Input id="volume" name="volume" type="number" step="0.001" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                        <InputError :message="errors.volume" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="total_cost">Precio total</Label>
                                        <Input id="total_cost" name="total_cost" type="number" step="0.01" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                        <InputError :message="errors.total_cost" />
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label for="station_name">Estación</Label>
                                    <Input id="station_name" name="station_name" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Texaco / Shell / Puma" required />
                                    <InputError :message="errors.station_name" />
                                </div>

                                <div class="grid gap-2">
                                    <Label for="notes">Nota</Label>
                                    <textarea id="notes" name="notes" rows="3" class="drivx-input min-h-20 rounded-2xl px-4 py-3 text-sm" placeholder="Observación rápida del repostaje..."></textarea>
                                    <InputError :message="errors.notes" />
                                </div>

                                <button type="submit" class="drivx-button w-full">Guardar repostaje</button>
                            </fieldset>
                        </Form>
                    </CardContent>
                </Card>

                <div class="space-y-4">
                    <EmptyState
                        v-if="entries.length === 0"
                        title="Todavía no hay repostajes"
                        description="Añade la primera carga para comenzar a construir tu histórico de consumo."
                    />
                    <Card v-for="entry in entries" :key="entry.id" class="drivx-surface border-white/8">
                        <CardHeader>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <CardTitle>{{ entry.vehicle }}</CardTitle>
                                    <CardDescription class="text-white/45">{{ formatDate(entry.occurredAt) }} · {{ entry.stationName || 'Estación no indicada' }}</CardDescription>
                                </div>
                                <div class="flex items-start gap-3">
                                    <span class="rounded-full bg-sky-500/18 px-3 py-1 text-xs font-medium text-sky-200">
                                        Repostaje
                                    </span>
                                    <Link
                                        :href="entry.editHref"
                                        class="inline-flex size-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04] text-white/65 transition hover:border-white/20 hover:text-white"
                                    >
                                        <SquarePen class="size-4" />
                                    </Link>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="grid gap-3 text-sm text-white/55 md:grid-cols-3">
                            <div>
                                <p class="text-xs uppercase tracking-wide">Volumen</p>
                                <p class="mt-1 font-medium text-white">{{ formatVolume(entry.volume, vehicle?.preferred_volume_unit || 'gal') }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide">Odómetro</p>
                                <p class="mt-1 font-medium text-white">{{ formatDistance(entry.odometer) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide">Coste</p>
                                <p class="mt-1 font-medium text-white">{{ formatCurrency(entry.totalCost, vehicle?.preferred_currency || 'DOP') }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide">Precio / unidad</p>
                                <p class="mt-1 font-medium text-white">{{ formatCurrency(entry.pricePerUnit, vehicle?.preferred_currency || 'DOP') }}</p>
                            </div>
                            <div v-if="entry.notes" class="md:col-span-3">
                                <p class="text-xs uppercase tracking-wide">Notas</p>
                                <p class="mt-1 leading-6">{{ entry.notes }}</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>