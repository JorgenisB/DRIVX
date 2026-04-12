<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

type FuelEntry = {
    id: number;
    occurredAt: string;
    odometer: number;
    volume: number;
    totalCost: number;
    stationName: string | null;
    notes: string | null;
};

const props = defineProps<{
    fuelEntry: FuelEntry;
}>();

const form = useForm({
    occurred_at: props.fuelEntry.occurredAt,
    odometer: String(props.fuelEntry.odometer),
    volume: String(props.fuelEntry.volume),
    total_cost: String(props.fuelEntry.totalCost),
    station_name: props.fuelEntry.stationName ?? '',
    notes: props.fuelEntry.notes ?? '',
});

function submit() {
    form.patch(`/fuel/${props.fuelEntry.id}`);
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Combustible', href: '/fuel' },
    { title: 'Editar', href: '#' },
];
</script>

<template>
    <Head title="Editar repostaje" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Combustible"
                title="Editar repostaje"
                description="Corrige fecha, coste, cantidad u observaciones sin perder el histórico del vehículo."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>Actualizar registro</CardTitle>
                    <CardDescription>El precio por unidad se recalcula automáticamente al guardar.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="occurred_at">Fecha</Label>
                                <input id="occurred_at" v-model="form.occurred_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.occurred_at" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="odometer">Odómetro</Label>
                                <input id="odometer" v-model="form.odometer" type="number" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.odometer" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="volume">Cantidad</Label>
                                <input id="volume" v-model="form.volume" type="number" step="0.001" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.volume" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="total_cost">Precio total</Label>
                                <input id="total_cost" v-model="form.total_cost" type="number" step="0.01" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.total_cost" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="station_name">Estación</Label>
                            <input id="station_name" v-model="form.station_name" class="drivx-input h-11 rounded-2xl border-white/8" required />
                            <InputError :message="form.errors.station_name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="notes">Nota</Label>
                            <textarea id="notes" v-model="form.notes" rows="4" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm"></textarea>
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="drivx-button flex-1" :disabled="form.processing">Guardar cambios</button>
                            <Link href="/fuel" class="drivx-button-secondary inline-flex items-center justify-center px-5">Cancelar</Link>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>