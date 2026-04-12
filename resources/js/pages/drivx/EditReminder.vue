<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

type Reminder = {
    id: number;
    title: string;
    description: string | null;
    category: string;
    dueAt: string | null;
    status: 'active' | 'completed';
};

const props = defineProps<{
    filter: string;
    minDueAt: string;
    reminder: Reminder;
}>();

const form = useForm({
    filter: props.filter,
    title: props.reminder.title,
    category: props.reminder.category,
    due_at: props.reminder.dueAt ?? '',
    status: props.reminder.status,
    description: props.reminder.description ?? '',
});

function submit() {
    form.patch(`/reminders/${props.reminder.id}`);
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Recordatorios', href: '/reminders' },
    { title: 'Editar', href: '#' },
];
</script>

<template>
    <Head title="Editar recordatorio" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Recordatorio"
                title="Editar recordatorio"
                description="Ajusta el aviso manual y vuelve al listado principal cuando termines."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>{{ reminder.title }}</CardTitle>
                    <CardDescription>Solo se permiten fechas futuras para mantener alertas válidas.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="title">Título</Label>
                                <input id="title" v-model="form.title" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.title" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="category">Categoría</Label>
                                <input id="category" v-model="form.category" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.category" />
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="due_at">Fecha futura</Label>
                                <input id="due_at" v-model="form.due_at" type="date" :min="minDueAt" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.due_at" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="status">Estado</Label>
                                <select id="status" v-model="form.status" class="drivx-input h-11 rounded-2xl px-4 text-sm">
                                    <option value="active">Activo</option>
                                    <option value="completed">Completado</option>
                                </select>
                                <InputError :message="form.errors.status" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Descripción</Label>
                            <textarea id="description" v-model="form.description" rows="5" class="drivx-input min-h-28 rounded-2xl px-4 py-3 text-sm"></textarea>
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="drivx-button flex-1" :disabled="form.processing">Guardar cambios</button>
                            <Link :href="`/reminders?filter=${filter}`" class="drivx-button-secondary inline-flex items-center justify-center px-5">Cancelar</Link>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>