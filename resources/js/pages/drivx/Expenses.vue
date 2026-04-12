<script setup lang="ts">
import { computed } from 'vue';
import { Form, Head, Link } from '@inertiajs/vue3';
import { SquarePen } from 'lucide-vue-next';
import EmptyState from '@/components/drivx/EmptyState.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatCurrency, formatDate } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type VehicleOption = {
    id: number;
    name: string;
    preferred_currency: string;
};

type Expense = {
    id: number;
    vehicleId: number;
    vehicle: string;
    title: string;
    category: string;
    amount: number;
    occurredAt: string;
    notes: string | null;
    editHref: string;
};

const props = defineProps<{
    vehicle: VehicleOption | null;
    expenses: Expense[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Gastos', href: '/expenses' },
];

const totalExpenses = computed(() =>
    props.expenses.reduce((sum, expense) => sum + expense.amount, 0),
);
</script>

<template>
    <Head title="Gastos" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Gastos"
                title="Gastos"
                description="Controla pagos del vehículo actual, más allá del combustible y del mantenimiento recurrente."
            />

            <div class="grid gap-4 md:grid-cols-2">
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Total registrado</CardDescription>
                        <CardTitle>{{ formatCurrency(totalExpenses) }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardDescription>Movimientos</CardDescription>
                        <CardTitle>{{ expenses.length }}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardTitle>Nuevo gasto</CardTitle>
                        <CardDescription>
                            Úsalo para parking, seguro, peajes, lavado, documentación o cualquier coste extraordinario.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Form action="/expenses" method="post" class="space-y-4" :reset-on-success="['title', 'category', 'amount', 'occurred_at', 'notes']" v-slot="{ errors, processing }">
                            <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.03] px-4 py-3 text-sm text-white/60">
                                Vehículo actual: <span class="font-medium text-white">{{ vehicle?.name || 'Sin vehículo configurado' }}</span>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="title">Concepto</Label>
                                    <Input id="title" name="title" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Seguro anual" required />
                                    <InputError :message="errors.title" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="category">Categoría</Label>
                                    <Input id="category" name="category" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Seguro" required />
                                    <InputError :message="errors.category" />
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="amount">Monto</Label>
                                    <Input id="amount" name="amount" type="number" step="0.01" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                    <InputError :message="errors.amount" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="occurred_at">Fecha</Label>
                                    <Input id="occurred_at" name="occurred_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                    <InputError :message="errors.occurred_at" />
                                </div>
                            </div>

                            <div class="grid gap-2">
                                <Label for="notes">Notas</Label>
                                <textarea id="notes" name="notes" rows="4" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm" placeholder="Proveedor, factura, periodicidad, observaciones..."></textarea>
                                <InputError :message="errors.notes" />
                            </div>

                            <button type="submit" class="drivx-button w-full" :disabled="processing">Guardar gasto</button>
                        </Form>
                    </CardContent>
                </Card>

                <div class="space-y-4">
                    <EmptyState
                        v-if="!vehicle"
                        title="No hay vehículos disponibles"
                        description="Crea un vehículo para empezar a registrar gastos."
                    />
                    <EmptyState
                        v-else-if="expenses.length === 0"
                        title="Sin gastos todavía"
                        description="Añade el primer gasto para ver la trazabilidad económica del vehículo."
                    />
                    <Card v-for="expense in expenses" :key="expense.id" class="drivx-surface border-white/8">
                        <CardHeader>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <CardTitle>{{ expense.title }}</CardTitle>
                                    <CardDescription class="text-white/45">{{ expense.vehicle }} · {{ expense.category }}</CardDescription>
                                </div>
                                <div class="flex items-start gap-3">
                                    <span class="rounded-full bg-rose-500/18 px-3 py-1 text-xs font-medium text-rose-200">
                                        {{ formatCurrency(expense.amount, vehicle?.preferred_currency || 'DOP') }}
                                    </span>
                                    <Link
                                        :href="expense.editHref"
                                        class="inline-flex size-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04] text-white/65 transition hover:border-white/20 hover:text-white"
                                    >
                                        <SquarePen class="size-4" />
                                    </Link>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm text-white/55">
                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <p class="text-xs uppercase tracking-wide">Fecha</p>
                                    <p class="mt-1 font-medium text-white">{{ formatDate(expense.occurredAt) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase tracking-wide">Categoría</p>
                                    <p class="mt-1 font-medium text-white">{{ expense.category }}</p>
                                </div>
                            </div>
                            <p v-if="expense.notes">{{ expense.notes }}</p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>