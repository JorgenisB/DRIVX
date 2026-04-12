<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, BellRing, Gauge, Wrench } from 'lucide-vue-next';
import EmptyState from '@/components/drivx/EmptyState.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import VehiclePhoto from '@/components/drivx/VehiclePhoto.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatCurrency, formatDate, formatDistance } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type Summary = {
    vehiclesCount: number;
    fuelSpend: number;
    expenseSpend: number;
    maintenanceSpend: number;
    totalSpend: number;
    upcomingMaintenanceCount: number;
    monthlySpend: number;
    previousMonthlySpend: number;
};

type PrimaryVehicle = {
    id: number;
    name: string;
    make: string | null;
    model: string | null;
    photoUrl: string | null;
    currentOdometer: number | null;
    nextMaintenance: {
        title: string;
        dueAt: string | null;
        dueOdometer: number | null;
    } | null;
    nextReminder: {
        title: string;
        dueAt: string | null;
    } | null;
    averageConsumption: number | null;
    averageConsumptionUnit: string | null;
};

type Vehicle = {
    id: number;
    name: string;
    subtitle: string;
    currentOdometer: number | null;
    licensePlate: string | null;
    lastFuelAt: string | null;
    nextMaintenanceTitle: string | null;
    nextMaintenanceAt: string | null;
    nextMaintenanceOdometer: number | null;
};

type UpcomingMaintenance = {
    id: number;
    title: string;
    vehicle: string;
    nextDueAt: string | null;
    nextDueOdometer: number | null;
};

type Activity = {
    id: string;
    type: string;
    title: string;
    vehicle: string;
    date: string;
    amount: number;
    meta: string;
};

defineProps<{
    summary: Summary;
    primaryVehicle: PrimaryVehicle | null;
    vehicles: Vehicle[];
    upcomingMaintenance: UpcomingMaintenance[];
    recentActivity: Activity[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Inicio', href: '/dashboard' }];

const quickLinks = [
    { title: 'Vehículos', href: '/vehicles', description: 'Gestionar garage' },
    { title: 'Combustible', href: '/fuel', description: 'Registrar carga' },
    { title: 'Mantenimiento', href: '/maintenance', description: 'Guardar servicio' },
    { title: 'Gastos', href: '/expenses', description: 'Añadir gasto' },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="DRIVX"
                title="Dashboard principal"
                description="Todo el control del vehículo en una vista pensada para móvil: estado actual, próximos avisos, gasto mensual y actividad reciente."
            />

            <EmptyState
                v-if="!primaryVehicle"
                title="Todavía no hay un vehículo principal"
                description="Crea tu primer vehículo para activar el dashboard con foto, consumo, gastos y recordatorios."
            >
                <Link href="/vehicles" class="drivx-button">
                    Agregar vehículo
                </Link>
            </EmptyState>

            <div v-else class="space-y-4">
                <Card class="overflow-hidden border-white/8 bg-[linear-gradient(160deg,rgba(40,12,55,0.98),rgba(11,8,24,0.98))] shadow-[0_20px_60px_rgba(0,0,0,0.45)]">
                    <CardContent class="space-y-5 p-4">
                        <VehiclePhoto :src="primaryVehicle.photoUrl" :alt="primaryVehicle.name" class="h-52 w-full" />

                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.3em] text-white/40">Vehículo principal</p>
                                <h2 class="mt-2 text-2xl font-semibold text-white">{{ primaryVehicle.name }}</h2>
                                <p class="text-sm text-white/55">
                                    {{ [primaryVehicle.make, primaryVehicle.model].filter(Boolean).join(' ') || 'Personalizado' }}
                                </p>
                            </div>

                            <div class="rounded-[1.25rem] border border-white/10 bg-white/[0.04] px-3 py-2 text-right">
                                <p class="text-[0.65rem] uppercase tracking-[0.24em] text-white/35">Km actual</p>
                                <p class="mt-1 text-lg font-semibold text-white">{{ formatDistance(primaryVehicle.currentOdometer) }}</p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-[1.5rem] border border-white/8 bg-white/[0.04] p-4">
                                <div class="flex items-center gap-2 text-white/45">
                                    <Wrench class="size-4" />
                                    <span class="text-[0.68rem] font-semibold uppercase tracking-[0.24em]">Próximo mantenimiento</span>
                                </div>
                                <p class="mt-3 text-base font-semibold text-white">
                                    {{ primaryVehicle.nextMaintenance?.title || 'Sin mantenimiento programado' }}
                                </p>
                                <p class="mt-1 text-sm text-white/50">
                                    {{ primaryVehicle.nextMaintenance?.dueAt ? formatDate(primaryVehicle.nextMaintenance?.dueAt) : formatDistance(primaryVehicle.nextMaintenance?.dueOdometer) }}
                                </p>
                            </div>

                            <div class="rounded-[1.5rem] border border-white/8 bg-white/[0.04] p-4">
                                <div class="flex items-center gap-2 text-white/45">
                                    <BellRing class="size-4" />
                                    <span class="text-[0.68rem] font-semibold uppercase tracking-[0.24em]">Próximo recordatorio</span>
                                </div>
                                <p class="mt-3 text-base font-semibold text-white">
                                    {{ primaryVehicle.nextReminder?.title || 'Sin recordatorios manuales' }}
                                </p>
                                <p class="mt-1 text-sm text-white/50">{{ formatDate(primaryVehicle.nextReminder?.dueAt) }}</p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="rounded-[1.5rem] border border-white/8 bg-[linear-gradient(135deg,rgba(255,45,122,0.16),rgba(255,45,122,0.05))] p-4">
                                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.24em] text-white/40">Gastos del mes</p>
                                <p class="mt-3 text-[clamp(1.15rem,5vw,1.9rem)] font-semibold leading-tight text-white [overflow-wrap:anywhere]">
                                    {{ formatCurrency(summary.monthlySpend) }}
                                </p>
                            </div>
                            <div class="rounded-[1.5rem] border border-white/8 bg-[linear-gradient(135deg,rgba(255,184,0,0.14),rgba(255,184,0,0.05))] p-4">
                                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.24em] text-white/40">Gasto mes anterior</p>
                                <p class="mt-3 text-[clamp(1.15rem,5vw,1.9rem)] font-semibold leading-tight text-white [overflow-wrap:anywhere]">
                                    {{ formatCurrency(summary.previousMonthlySpend) }}
                                </p>
                            </div>
                            <div class="rounded-[1.5rem] border border-white/8 bg-[linear-gradient(135deg,rgba(56,189,248,0.16),rgba(56,189,248,0.05))] p-4">
                                <div class="flex items-center gap-2 text-white/40">
                                    <Gauge class="size-4" />
                                    <span class="text-[0.68rem] font-semibold uppercase tracking-[0.24em]">Consumo promedio</span>
                                </div>
                                <p class="mt-3 text-2xl font-semibold text-white">
                                    {{ primaryVehicle.averageConsumption !== null ? `${primaryVehicle.averageConsumption} ${primaryVehicle.averageConsumptionUnit || 'GAL/100km'}` : 'N/D' }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <div class="grid gap-3 grid-cols-2">
                    <Link v-for="link in quickLinks" :key="link.href" :href="link.href" class="drivx-surface block rounded-[1.5rem] border border-white/8 p-4 transition hover:border-white/14">
                        <p class="font-medium text-white">{{ link.title }}</p>
                        <p class="mt-1 text-sm text-white/50">{{ link.description }}</p>
                        <ArrowRight class="mt-4 size-4 text-white/30" />
                    </Link>
                </div>

                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardTitle>Actividad reciente</CardTitle>
                        <CardDescription>Línea de tiempo combinada del garage.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="recentActivity.length === 0"
                            title="Aún no hay actividad"
                            description="Usa el botón flotante + para registrar combustible, mantenimiento, gastos o notas."
                        />
                        <div v-else class="space-y-3">
                            <div v-for="item in recentActivity" :key="item.id" class="rounded-[1.5rem] border border-white/8 bg-white/[0.03] p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-white">{{ item.title }}</p>
                                        <p class="text-sm text-white/50">{{ item.vehicle }} · {{ formatDate(item.date) }}</p>
                                        <p class="mt-1 text-sm text-white/40">{{ item.meta }}</p>
                                    </div>
                                    <span class="text-sm font-semibold text-white">{{ formatCurrency(item.amount) }}</span>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
