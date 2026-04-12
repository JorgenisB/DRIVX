<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from 'vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Camera, Events, Off, On } from '@/lib/native/bridge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

type MaintenanceRecord = {
    id: number;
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
    maintenanceRecord: MaintenanceRecord;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Mantenimiento', href: '/maintenance' },
    { title: 'Editar', href: '#' },
];

const page = usePage();
const nativeRuntime = computed(() => Boolean(page.props.nativeRuntime));
const nativeAttachmentLabel = ref('');
const attachmentError = ref('');
const fallbackAttachmentInput = useTemplateRef('fallbackAttachmentInput');

const cameraCaptureId = 'edit-maintenance-photo-camera';
const galleryPickId = 'edit-maintenance-photo-gallery';

const form = useForm({
    title: props.maintenanceRecord.title,
    category: props.maintenanceRecord.category,
    description: props.maintenanceRecord.description ?? '',
    performed_at: props.maintenanceRecord.performedAt,
    odometer: props.maintenanceRecord.odometer != null ? String(props.maintenanceRecord.odometer) : '',
    cost: String(props.maintenanceRecord.cost),
    location: props.maintenanceRecord.location ?? '',
    next_due_at: props.maintenanceRecord.nextDueAt ?? '',
    notes: props.maintenanceRecord.notes ?? '',
    native_attachment_path: '',
    attachment: null as File | null,
});

function setNativeAttachment(path: string, label: string) {
    form.native_attachment_path = path;
    nativeAttachmentLabel.value = label;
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
    form.native_attachment_path = '';
    form.attachment = file;
    nativeAttachmentLabel.value = file.name;
    attachmentError.value = '';
}

function handlePhotoCancelled() {
    if (!form.native_attachment_path) {
        nativeAttachmentLabel.value = '';
    }
}

function submit() {
    form.patch(`/maintenance/${props.maintenanceRecord.id}`);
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
</script>

<template>
    <Head title="Editar mantenimiento" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Mantenimiento"
                title="Editar mantenimiento"
                description="Ajusta servicio, coste, fecha y reemplaza la evidencia fotográfica si hace falta."
            />

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>{{ maintenanceRecord.title }}</CardTitle>
                    <CardDescription>Si cambias la imagen, la anterior se sustituye por la nueva.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="title">Tipo de mantenimiento</Label>
                                <input id="title" v-model="form.title" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.title" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="category">Categoría</Label>
                                <input id="category" v-model="form.category" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.category" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Descripción</Label>
                            <textarea id="description" v-model="form.description" rows="4" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm"></textarea>
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="performed_at">Fecha</Label>
                                <input id="performed_at" v-model="form.performed_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.performed_at" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="odometer">Kilometraje</Label>
                                <input id="odometer" v-model="form.odometer" type="number" min="0" class="drivx-input h-11 rounded-2xl border-white/8" />
                                <InputError :message="form.errors.odometer" />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="cost">Costo</Label>
                                <input id="cost" v-model="form.cost" type="number" step="0.01" min="0" class="drivx-input h-11 rounded-2xl border-white/8" required />
                                <InputError :message="form.errors.cost" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="location">Lugar</Label>
                                <input id="location" v-model="form.location" class="drivx-input h-11 rounded-2xl border-white/8" />
                                <InputError :message="form.errors.location" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="next_due_at">Próximo mantenimiento</Label>
                            <input id="next_due_at" v-model="form.next_due_at" type="date" class="drivx-input h-11 rounded-2xl border-white/8" />
                            <InputError :message="form.errors.next_due_at" />
                        </div>

                        <div class="grid gap-2">
                            <Label>Adjuntar foto (opcional)</Label>
                            <input
                                ref="fallbackAttachmentInput"
                                type="file"
                                accept="image/*"
                                class="sr-only"
                                @change="handleWebAttachmentChange"
                            />
                            <div class="grid gap-3 rounded-[1.5rem] border border-dashed border-white/10 bg-white/[0.03] p-4">
                                <div v-if="maintenanceRecord.attachmentUrl" class="rounded-2xl border border-white/10 bg-white/[0.03] p-3 text-sm text-white/60">
                                    Imagen actual:
                                    <a :href="maintenanceRecord.attachmentUrl" target="_blank" class="font-medium text-[#ff84b7]">ver adjunto</a>
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    <button type="button" class="drivx-button-secondary px-5" @click="takePhoto">Tomar foto</button>
                                    <button type="button" class="drivx-button-secondary px-5" @click="choosePhoto">Elegir de galería</button>
                                </div>
                                <p v-if="nativeAttachmentLabel" class="text-sm text-emerald-300">✓ {{ nativeAttachmentLabel }}</p>
                                <p v-else class="text-sm text-white/40">Sin imagen nueva seleccionada</p>
                                <p v-if="attachmentError" class="text-sm text-amber-200">{{ attachmentError }}</p>
                            </div>
                            <InputError :message="form.errors.attachment" />
                            <InputError :message="form.errors.native_attachment_path" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="notes">Notas</Label>
                            <textarea id="notes" v-model="form.notes" rows="5" class="drivx-input min-h-28 rounded-2xl px-4 py-3 text-sm"></textarea>
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div class="flex gap-3">
                            <button type="submit" class="drivx-button flex-1" :disabled="form.processing">Guardar cambios</button>
                            <Link href="/maintenance" class="drivx-button-secondary inline-flex items-center justify-center px-5">Cancelar</Link>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>