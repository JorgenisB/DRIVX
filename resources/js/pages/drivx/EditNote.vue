<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

type Note = {
    id: number;
    title: string;
    content: string;
    kind: 'note' | 'event';
    occurredAt: string;
};

const props = defineProps<{
    note: Note;
}>();

const form = useForm({
    kind: props.note.kind,
    title: props.note.title,
    occurred_at: props.note.occurredAt,
    content: props.note.content,
});

function submit() {
    form.patch(`/notes/${props.note.id}`);
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Notas/Eventos', href: '/notes' },
    { title: 'Editar', href: '#' },
];
</script>

<template>
    <Head title="Editar nota o evento" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Bitácora"
                title="Editar nota o evento"
                description="La fecha registrada sigue siendo la fecha usada para programar la notificación local."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>{{ note.title }}</CardTitle>
                    <CardDescription>Actualiza el contenido sin perder el vínculo con la fecha del aviso.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">

                        <div class="grid gap-2">
                            <Label for="kind">Tipo</Label>
                            <select id="kind" v-model="form.kind" class="drivx-input h-11 rounded-2xl px-4 text-sm" required>
                                <option value="note">Nota</option>
                                <option value="event">Evento</option>
                            </select>
                            <InputError :message="form.errors.kind" />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="title">Título</Label>
                                <input id="title" v-model="form.title" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.title" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="occurred_at">Fecha</Label>
                                <input id="occurred_at" v-model="form.occurred_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.occurred_at" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="content">Contenido</Label>
                            <textarea id="content" v-model="form.content" rows="6" class="drivx-input min-h-32 rounded-2xl px-4 py-3 text-sm" required></textarea>
                            <InputError :message="form.errors.content" />
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="drivx-button flex-1" :disabled="form.processing">Guardar cambios</button>
                            <Link href="/notes" class="drivx-button-secondary inline-flex items-center justify-center px-5">Cancelar</Link>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>