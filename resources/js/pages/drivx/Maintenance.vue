<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { SquarePen } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from 'vue';
import EmptyState from '@/components/drivx/EmptyState.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Camera, Events, Off, On } from '@/lib/native/bridge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatCurrency, formatDate, formatDistance } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type VehicleOption = {
    id: number;
    name: string;
    preferred_currency: string;
};

type MaintenanceRecord = {
    id: number;
    vehicleId: number;
    vehicle: string;
    title: string;
    category: string;
    description: string | null;
    performedAt: string;
    odometer: number | null;
    cost: number;
    location: string | null;
    attachmentUrl: string | null;
    nextDueAt: string | null;
    notes: string | null;
    editHref: string;
};

type NativeCameraPayload = {
    id?: string;
    path?: string;
};

type NativeGalleryPayload = {
    id?: string;
    files?: Array<{ path?: string } | string>;
};

const props = defineProps<{
    vehicle: VehicleOption | null;
    records: MaintenanceRecord[];
}>();

const page = usePage();
const nativeRuntime = computed(() => Boolean(page.props.nativeRuntime));
const nativeAttachmentPath = ref('');
const nativeAttachmentLabel = ref('');
const attachmentError = ref('');
const fallbackAttachmentInput = useTemplateRef('fallbackAttachmentInput');

const cameraCaptureId = 'maintenance-photo-camera';
const galleryPickId = 'maintenance-photo-gallery';

function setNativeAttachment(path: string, label: string) {
    nativeAttachmentPath.value = path;
    nativeAttachmentLabel.value = label;
    attachmentError.value = '';
}

function resetAttachmentSelection() {
    nativeAttachmentPath.value = '';
    nativeAttachmentLabel.value = '';
    attachmentError.value = '';
}

function handlePhotoTaken(payload?: NativeCameraPayload) {
    if (!payload?.path) return;
    if (payload.id && payload.id !== cameraCaptureId) return;
    setNativeAttachment(payload.path, 'Foto tomada con la cámara');
}

function handleMediaSelected(payload?: NativeGalleryPayload) {
    if (payload?.id && payload.id !== galleryPickId) return;
    if (!Array.isArray(payload?.files) || (payload?.files?.length ?? 0) === 0) return;
    const firstFile = (payload!.files as Array<{ path?: string } | string>)[0];
    const selectedPath = typeof firstFile === 'string' ? firstFile : firstFile?.path;
    if (!selectedPath) return;

    setNativeAttachment(selectedPath, 'Imagen elegida de la galería');
}

async function takePhoto() {
    attachmentError.value = '';
    if (nativeRuntime.value) {
        try {
            await Camera.getPhoto().id(cameraCaptureId);
            return;
        } catch { /* fall through */ }
    }
    fallbackAttachmentInput.value?.click();
}

async function choosePhoto() {
    attachmentError.value = '';
    if (nativeRuntime.value) {
        try {
            await Camera.pickImages().images().maxItems(1).id(galleryPickId);
            return;
        } catch { /* fall through */ }
    }
    fallbackAttachmentInput.value?.click();
}

function handleWebAttachmentChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    nativeAttachmentPath.value = '';
    nativeAttachmentLabel.value = file.name;
    attachmentError.value = '';
}

function handlePhotoCancelled() {
    if (!nativeAttachmentPath.value) {
        nativeAttachmentLabel.value = '';
    }
}

onMounted(() => {
    On(Events.Camera.PhotoTaken, handlePhotoTaken);
    On(Events.Camera.PhotoCancelled, handlePhotoCancelled);
    On(Events.Gallery.MediaSelected, handleMediaSelected);
});

onUnmounted(() => {
    Off(Events.Camera.PhotoTaken, handlePhotoTaken);
    Off(Events.Camera.PhotoCancelled, handlePhotoCancelled);
    Off(Events.Gallery.MediaSelected, handleMediaSelected);
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Mantenimiento', href: '/maintenance' },
];
</script>

<template>
    <Head title="Mantenimiento" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Mantenimiento"
                title="Mantenimiento"
                description="Registra servicios, piezas y próximas intervenciones con recordatorios basados en fecha."
            />

            <div class="space-y-6">
                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardTitle>Nuevo mantenimiento</CardTitle>
                        <CardDescription>
                            Guarda la intervención y deja programado el próximo aviso por fecha.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            v-if="!vehicle"
                            title="Primero crea tu vehículo"
                            description="Necesitas tu vehículo principal antes de registrar mantenimientos."
                        />
                        <Form
                            action="/maintenance"
                            method="post"
                            enctype="multipart/form-data"
                            class="space-y-4"
                            :reset-on-success="['title', 'category', 'description', 'performed_at', 'odometer', 'cost', 'location', 'native_attachment_path', 'next_due_at', 'notes']"
                            @success="resetAttachmentSelection"
                            v-slot="{ errors, processing }"
                        >
                            <fieldset :disabled="!vehicle || processing" class="space-y-4">
                                <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.04] px-4 py-3 text-sm text-white/60">
                                    Vehículo activo: <span class="font-semibold text-white">{{ vehicle?.name || 'No configurado' }}</span>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="title">Tipo de mantenimiento</Label>
                                        <Input id="title" name="title" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Cambio de aceite" required />
                                        <InputError :message="errors.title" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="category">Categoría</Label>
                                        <Input id="category" name="category" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Motor" required />
                                        <InputError :message="errors.category" />
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label for="description">Descripción</Label>
                                    <textarea id="description" name="description" rows="3" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm" placeholder="Qué se hizo, piezas usadas, observaciones..."></textarea>
                                    <InputError :message="errors.description" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="performed_at">Fecha</Label>
                                        <Input id="performed_at" name="performed_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                        <InputError :message="errors.performed_at" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="odometer">Kilometraje</Label>
                                        <Input id="odometer" name="odometer" type="number" min="0" class="drivx-input h-11 rounded-2xl border-white/8" />
                                        <InputError :message="errors.odometer" />
                                    </div>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="cost">Costo</Label>
                                        <Input id="cost" name="cost" type="number" step="0.01" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                        <InputError :message="errors.cost" />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="location">Lugar</Label>
                                        <Input id="location" name="location" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Taller oficial / casa / barrio" />
                                        <InputError :message="errors.location" />
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label for="next_due_at">Próximo mantenimiento</Label>
                                    <Input id="next_due_at" name="next_due_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" />
                                    <InputError :message="errors.next_due_at" />
                                </div>

                                <div class="grid gap-2">
                                    <Label for="attachment">Adjuntar foto (opcional)</Label>
                                    <input type="hidden" name="native_attachment_path" :value="nativeAttachmentPath" />
                                    <input
                                        id="attachment"
                                        ref="fallbackAttachmentInput"
                                        name="attachment"
                                        type="file"
                                        accept="image/*"
                                        class="sr-only"
                                        @change="handleWebAttachmentChange"
                                    />
                                    <div class="grid gap-3 rounded-[1.5rem] border border-dashed border-white/10 bg-white/[0.03] p-4">
                                        <div class="flex flex-wrap gap-3">
                                            <button type="button" class="drivx-button-secondary px-5" @click="takePhoto">Tomar foto</button>
                                            <button type="button" class="drivx-button-secondary px-5" @click="choosePhoto">Elegir de galería</button>
                                        </div>
                                        <p v-if="nativeAttachmentLabel" class="text-sm text-emerald-300">✓ {{ nativeAttachmentLabel }}</p>
                                        <p v-else class="text-sm text-white/40">Sin imagen seleccionada</p>
                                        <p v-if="attachmentError" class="text-sm text-amber-200">{{ attachmentError }}</p>
                                    </div>
                                    <InputError :message="errors.attachment" />
                                    <InputError :message="errors.native_attachment_path" />
                                </div>

                                <div class="grid gap-2">
                                    <Label for="notes">Notas</Label>
                                    <textarea id="notes" name="notes" rows="4" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm" placeholder="Repuestos usados, taller, garantía, observaciones..."></textarea>
                                    <InputError :message="errors.notes" />
                                </div>

                                <button type="submit" class="drivx-button w-full">Guardar mantenimiento</button>
                            </fieldset>
                        </Form>
                    </CardContent>
                </Card>

                <div class="space-y-4">
                    <EmptyState
                        v-if="records.length === 0"
                        title="Sin mantenimientos todavía"
                        description="Registra el primer servicio para poder calcular próximos avisos."
                    />
                    <Card v-for="record in records" :key="record.id" class="drivx-surface border-white/8">
                        <CardHeader>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <CardTitle>{{ record.title }}</CardTitle>
                                    <CardDescription class="text-white/45">{{ record.vehicle }} · {{ record.category }}</CardDescription>
                                </div>
                                <div class="flex items-start gap-3">
                                    <span class="rounded-full bg-amber-500/18 px-3 py-1 text-xs font-medium text-amber-200">
                                        {{ formatCurrency(record.cost, props.vehicle?.preferred_currency || 'DOP') }}
                                    </span>
                                    <Link
                                        :href="record.editHref"
                                        class="inline-flex size-10 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04] text-white/65 transition hover:border-white/20 hover:text-white"
                                    >
                                        <SquarePen class="size-4" />
                                    </Link>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="grid gap-3 text-sm text-white/55 sm:grid-cols-2">
                            <div>
                                <p class="text-xs uppercase tracking-wide">Realizado</p>
                                <p class="mt-1 font-medium text-white">{{ formatDate(record.performedAt) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide">Odómetro</p>
                                <p class="mt-1 font-medium text-white">{{ formatDistance(record.odometer) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide">Siguiente fecha</p>
                                <p class="mt-1 font-medium text-white">{{ formatDate(record.nextDueAt) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide">Lugar</p>
                                <p class="mt-1 font-medium text-white">{{ record.location || 'No indicado' }}</p>
                            </div>
                            <div v-if="record.attachmentUrl">
                                <p class="text-xs uppercase tracking-wide">Foto</p>
                                <a :href="record.attachmentUrl" target="_blank" class="mt-1 inline-flex font-medium text-[#ff84b7]">Ver adjunto</a>
                            </div>
                            <div v-if="record.description" class="sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide">Descripción</p>
                                <p class="mt-1 leading-6">{{ record.description }}</p>
                            </div>
                            <div v-if="record.notes" class="sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide">Notas</p>
                                <p class="mt-1 leading-6">{{ record.notes }}</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>