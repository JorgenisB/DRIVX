<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from 'vue';
import PageHeader from '@/components/drivx/PageHeader.vue';
import EmptyState from '@/components/drivx/EmptyState.vue';
import VehiclePhoto from '@/components/drivx/VehiclePhoto.vue';
import InputError from '@/components/InputError.vue';
import { Camera, Events, Off, On } from '@/lib/native/bridge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDistance } from '@/lib/drivx';
import { type BreadcrumbItem } from '@/types';

type Vehicle = {
    id: number;
    name: string;
    make: string | null;
    model: string | null;
    year: number | null;
    licensePlate: string | null;
    vin: string | null;
    photoUrl: string | null;
    currentOdometer: number | null;
    fuelEntriesCount: number;
    maintenanceRecordsCount: number;
    expensesCount: number;
    preferredCurrency: string;
    preferredDistanceUnit: string;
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
    vehicle: Vehicle | null;
}>();

const page = usePage();
const nativeRuntime = computed(() => Boolean(page.props.nativeRuntime));
const nativePhotoLabel = ref('');
const photoError = ref('');
const fallbackPhotoInput = useTemplateRef('fallbackPhotoInput');

// IDs to correlate events to this specific capture session
const cameraCaptureId = 'vehicle-photo-camera';
const galleryPickId = 'vehicle-photo-gallery';

const form = useForm({
    name: props.vehicle?.name ?? '',
    make: props.vehicle?.make ?? '',
    model: props.vehicle?.model ?? '',
    year: props.vehicle?.year != null ? String(props.vehicle.year) : '',
    license_plate: props.vehicle?.licensePlate ?? '',
    vin: props.vehicle?.vin ?? '',
    current_odometer: props.vehicle?.currentOdometer != null ? String(props.vehicle.currentOdometer) : '',
    preferred_distance_unit: props.vehicle?.preferredDistanceUnit ?? 'km',
    preferred_currency: 'DOP',
    notes: props.vehicle?.notes ?? '',
    native_photo_path: '',
    photo: null as File | null,
});

function setNativePhoto(path: string, label: string) {
    form.native_photo_path = path;
    nativePhotoLabel.value = label;
    photoError.value = '';
}

function handlePhotoTaken(payload?: NativeCameraPayload) {
    if (!payload?.path) return;
    if (payload.id && payload.id !== cameraCaptureId) return;
    setNativePhoto(payload.path, 'Foto tomada con la cámara');
}

function handleMediaSelected(payload?: NativeGalleryPayload) {
    if (payload?.id && payload.id !== galleryPickId) return;
    if (!Array.isArray(payload?.files) || (payload?.files?.length ?? 0) === 0) return;

    const firstFile = (payload!.files as Array<{ path?: string } | string>)[0];
    const selectedPath = typeof firstFile === 'string' ? firstFile : firstFile?.path;
    if (!selectedPath) return;

    setNativePhoto(selectedPath, 'Foto elegida de la galería');
}

async function takePhoto() {
    photoError.value = '';
    if (nativeRuntime.value) {
        try {
            await Camera.getPhoto().id(cameraCaptureId);
            return;
        } catch {
            // fall through to web fallback
        }
    }
    fallbackPhotoInput.value?.click();
}

async function choosePhoto() {
    photoError.value = '';
    if (nativeRuntime.value) {
        try {
            await Camera.pickImages().images().maxItems(1).id(galleryPickId);
            return;
        } catch {
            // fall through to web fallback
        }
    }
    fallbackPhotoInput.value?.click();
}

function handleWebPhotoChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    form.native_photo_path = '';
    form.photo = file;
    nativePhotoLabel.value = file.name;
    photoError.value = '';
}

function handlePhotoCancelled() {
    if (!form.native_photo_path) {
        nativePhotoLabel.value = '';
    }
}

function submit() {
    if (props.vehicle) {
        form.patch(`/vehicles/${props.vehicle.id}`);
    } else {
        form.post('/vehicles');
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
    { title: 'Vehículos', href: '/vehicles' },
];
</script>

<template>
    <Head title="Vehículos" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Vehículo"
                title="Vehículos"
                description="Por ahora DRIVX trabaja con un solo vehículo. Desde aquí puedes crear, editar datos y cambiar la foto principal."
            />

            <div class="space-y-6">
                <div class="space-y-4">
                    <EmptyState
                        v-if="!vehicle"
                        title="Todavía no tienes vehículos registrados"
                        description="Crea tu primer vehículo para activar combustible, mantenimiento, gastos y recordatorios."
                    />

                    <div v-else class="space-y-4">
                        <Card class="drivx-surface overflow-hidden border-white/8">
                            <CardContent class="space-y-4 p-4 text-sm text-white/55">
                                <div class="grid grid-cols-[5.5rem_1fr] gap-4">
                                    <VehiclePhoto :src="vehicle.photoUrl" :alt="vehicle.name" class="h-[5.5rem] w-[5.5rem]" />
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <CardTitle class="text-white">{{ vehicle.name }}</CardTitle>
                                                <CardDescription class="text-white/45">
                                                    {{ [vehicle.make, vehicle.model, vehicle.year].filter(Boolean).join(' ') || 'Vehículo personalizado' }}
                                                </CardDescription>
                                            </div>
                                        </div>
                                        <p class="mt-3 text-sm text-white/45">{{ vehicle.licensePlate || 'Sin matrícula' }}</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-xs uppercase tracking-wide">Odómetro</p>
                                        <p class="mt-1 font-medium text-white">
                                            {{ formatDistance(vehicle.currentOdometer, vehicle.preferredDistanceUnit) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase tracking-wide">Matrícula</p>
                                        <p class="mt-1 font-medium text-white">
                                            {{ vehicle.licensePlate || 'Sin matrícula' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-3 rounded-[1.25rem] bg-white/[0.04] p-3 text-center">
                                    <div>
                                        <p class="text-xs uppercase tracking-wide">Fuel</p>
                                        <p class="mt-1 text-base font-semibold text-white">{{ vehicle.fuelEntriesCount }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase tracking-wide">Mant.</p>
                                        <p class="mt-1 text-base font-semibold text-white">{{ vehicle.maintenanceRecordsCount }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase tracking-wide">Gastos</p>
                                        <p class="mt-1 text-base font-semibold text-white">{{ vehicle.expensesCount }}</p>
                                    </div>
                                </div>

                                <p v-if="vehicle.notes" class="line-clamp-3">{{ vehicle.notes }}</p>
                            </CardContent>
                        </Card>
                    </div>
                </div>

                <Card class="drivx-surface border-white/8">
                    <CardHeader>
                        <CardTitle>{{ vehicle ? 'Gestionar mi vehículo' : 'Nuevo vehículo' }}</CardTitle>
                        <CardDescription>
                            {{ vehicle ? 'Actualiza los datos principales y reemplaza la foto cuando quieras.' : 'Configura los datos base para activar el resto de módulos de DRIVX.' }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form @submit.prevent="submit" class="space-y-4">

                            <div class="grid gap-2">
                                <Label for="name">Nombre</Label>
                                <input id="name" v-model="form.name" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Mi Mazda 3" required />
                                <InputError :message="form.errors.name" />
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="make">Marca</Label>
                                    <input id="make" v-model="form.make" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Mazda" />
                                    <InputError :message="form.errors.make" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="model">Modelo</Label>
                                    <input id="model" v-model="form.model" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="3 Sedan" />
                                    <InputError :message="form.errors.model" />
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="year">Año</Label>
                                    <input id="year" v-model="form.year" type="number" min="1900" max="2100" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="2022" />
                                    <InputError :message="form.errors.year" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="license_plate">Matrícula</Label>
                                    <input id="license_plate" v-model="form.license_plate" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="1234-ABC" />
                                    <InputError :message="form.errors.license_plate" />
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="current_odometer">Odómetro actual</Label>
                                    <input id="current_odometer" v-model="form.current_odometer" type="number" min="0" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="45200" />
                                    <InputError :message="form.errors.current_odometer" />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="vin">VIN</Label>
                                    <input id="vin" v-model="form.vin" class="drivx-input h-11 rounded-2xl border-white/8" placeholder="Opcional" />
                                    <InputError :message="form.errors.vin" />
                                </div>
                            </div>

                            <div class="grid gap-2">
                                <Label>Foto del carro</Label>

                                <!-- Hidden file input — used as web fallback and on-desktop picker -->
                                <input
                                    ref="fallbackPhotoInput"
                                    type="file"
                                    accept="image/*"
                                    class="sr-only"
                                    @change="handleWebPhotoChange"
                                />

                                <!-- Buttons: always visible. On mobile the Camera bridge fires the event; on web the label clicks the input -->
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <button type="button" class="drivx-button-secondary w-full" @click="choosePhoto">
                                        Elegir de galería
                                    </button>
                                    <button type="button" class="drivx-button w-full" @click="takePhoto">
                                        Tomar foto
                                    </button>
                                </div>

                                <!-- Feedback -->
                                <div v-if="nativePhotoLabel" class="rounded-[1rem] border border-emerald-400/15 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-200">
                                    ✓ {{ nativePhotoLabel }}
                                </div>
                                <div v-if="photoError" class="rounded-[1rem] border border-rose-400/15 bg-rose-400/10 px-4 py-3 text-sm text-rose-200">
                                    {{ photoError }}
                                </div>

                                <InputError :message="form.errors.native_photo_path || form.errors.photo" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="preferred_distance_unit">Distancia</Label>
                                <select id="preferred_distance_unit" v-model="form.preferred_distance_unit" class="drivx-input h-11 rounded-2xl px-4 text-sm">
                                    <option value="km">km</option>
                                    <option value="mi">mi</option>
                                </select>
                            </div>

                            <div class="grid gap-2">
                                <Label for="notes">Notas</Label>
                                <textarea id="notes" v-model="form.notes" rows="4" class="drivx-input min-h-24 rounded-2xl px-4 py-3 text-sm" placeholder="Color, seguro, kilometraje estimado por año, detalles relevantes..."></textarea>
                                <InputError :message="form.errors.notes" />
                            </div>

                            <button type="submit" class="drivx-button w-full" :disabled="form.processing">{{ vehicle ? 'Guardar cambios' : 'Crear vehículo' }}</button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>