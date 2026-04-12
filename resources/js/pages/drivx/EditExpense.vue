<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

type Expense = {
    id: number;
    title: string;
    category: string;
    amount: number;
    occurredAt: string;
    notes: string | null;
};

const props = defineProps<{
    expense: Expense;
}>();

const form = useForm({
    title: props.expense.title,
    category: props.expense.category,
    amount: String(props.expense.amount),
    occurred_at: props.expense.occurredAt,
    notes: props.expense.notes ?? '',
});

function submit() {
    form.patch(`/expenses/${props.expense.id}`);
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Gastos', href: '/expenses' },
    { title: 'Editar', href: '#' },
];
</script>

<template>
    <Head title="Editar gasto" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Gastos"
                title="Editar gasto"
                description="Ajusta monto, categoría o contexto sin duplicar movimientos."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>{{ expense.title }}</CardTitle>
                    <CardDescription>Actualiza la información y vuelve al historial general.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="title">Concepto</Label>
                                <input id="title" v-model="form.title" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.title" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="category">Categoría</Label>
                                <input id="category" v-model="form.category" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.category" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="amount">Monto</Label>
                                <input id="amount" v-model="form.amount" type="number" step="0.01" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.amount" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="occurred_at">Fecha</Label>
                                <input id="occurred_at" v-model="form.occurred_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.occurred_at" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="notes">Notas</Label>
                            <textarea id="notes" v-model="form.notes" rows="5" class="drivx-input min-h-28 rounded-2xl px-4 py-3 text-sm"></textarea>
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="drivx-button flex-1" :disabled="form.processing">Guardar cambios</button>
                            <Link href="/expenses" class="drivx-button-secondary inline-flex items-center justify-center px-5">Cancelar</Link>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>