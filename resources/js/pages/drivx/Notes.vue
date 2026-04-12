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
import { formatDate } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type Note = {
    id: number;
    vehicleId: number;
    vehicle: string;
    title: string;
    content: string;
    kind: 'note' | 'event';
    occurredAt: string;
    editHref: string;
};

defineProps<{
    vehicle: { id: number; name: string } | null;
    notes: Note[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Notas/Eventos', href: '/notes' },
];
</script>

<template>
    <Head title="Notas y eventos" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Bitácora"
                title="Notas y eventos"
                description="Guarda incidencias, citas, accesorios, ideas o cualquier evento relevante del vehículo."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>Nueva nota / evento</CardTitle>
                    <CardDescription>Queda disponible desde el botón central flotante y también desde esta vista.</CardDescription>
                </CardHeader>
                <CardContent>
                    <Form action="/notes" method="post" class="space-y-4" :reset-on-success="['kind', 'title', 'occurred_at', 'content']" v-slot="{ errors, processing }">
                        <div class="space-y-3">
                            <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.03] px-4 py-3 text-sm text-white/60">
                                Vehículo actual: <span class="font-medium text-white">{{ vehicle?.name || 'Sin vehículo configurado' }}</span>
                            </div>
                            <div class="grid gap-2">
                                <Label for="kind">Tipo</Label>
                                <select id="kind" name="kind" class="drivx-input h-11 rounded-2xl px-4 text-sm" required>
                                    <option value="note">Nota</option>
                                    <option value="event">Evento</option>
                                </select>
                                <InputError :message="errors.kind" />
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="title">Título</Label>
                                <Input id="title" name="title" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Cambio de neumáticos" required />
                                <InputError :message="errors.title" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="occurred_at">Fecha</Label>
                                <Input id="occurred_at" name="occurred_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="errors.occurred_at" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="content">Contenido</Label>
                            <textarea id="content" name="content" rows="4" class="drivx-input min-h-28 rounded-2xl px-4 py-3 text-sm" placeholder="Añade contexto, decisiones, ideas o cualquier detalle útil..." required></textarea>
                            <InputError :message="errors.content" />
                        </div>

                        <button type="submit" class="drivx-button w-full" :disabled="processing">Guardar entrada</button>
                    </Form>
                </CardContent>
            </Card>

            <div class="space-y-3">
                <EmptyState
                    v-if="notes.length === 0"
                    title="Sin notas todavía"
                    description="Empieza a documentar incidencias, ideas y eventos relevantes del vehículo."
                />

                <Card v-for="note in notes" :key="note.id" class="drivx-surface border-white/8">
                    <CardContent class="space-y-3 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full bg-white/8 px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-white/55">{{ note.kind === 'event' ? 'Evento' : 'Nota' }}</span>
                                    <span class="text-xs text-white/35">{{ formatDate(note.occurredAt) }}</span>
                                </div>
                                <p class="mt-2 text-base font-semibold text-white">{{ note.title }}</p>
                                <p class="text-sm text-white/50">{{ note.vehicle }}</p>
                            </div>
                            <Link
                                :href="note.editHref"
                                class="inline-flex size-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04] text-white/65 transition hover:border-white/20 hover:text-white"
                            >
                                <SquarePen class="size-4" />
                            </Link>
                        </div>
                        <p class="text-sm leading-6 text-white/55">{{ note.content }}</p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>