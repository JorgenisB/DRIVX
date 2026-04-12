<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BellRing, ChevronRight, Palette, ShieldCheck, Smartphone, UserCircle2, Wrench } from 'lucide-vue-next';
import PageHeader from '@/components/drivx/PageHeader.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { checkLocalNotificationPermission, requestLocalNotificationPermission, type LocalNotificationPermissionStatus } from '@/lib/native/localNotifications';
import { type BreadcrumbItem } from '@/types';

type Vehicle = {
    id: number;
    name: string;
    preferred_currency: string;
    preferred_distance_unit: string;
    license_plate: string | null;
};

const props = defineProps<{
    vehicle: Vehicle | null;
    localNotificationsSyncUrl: string;
}>();

const page = usePage();
const nativeRuntime = computed(() => Boolean(page.props.nativeRuntime));
const permissionStatus = ref<LocalNotificationPermissionStatus>('unsupported');
const permissionMessage = ref('Las notificaciones nativas están disponibles dentro de la app mobile.');
const isRequestingPermission = ref(false);
const isSyncingNotifications = ref(false);

const statusLabel = computed(() => {
    const labels: Record<LocalNotificationPermissionStatus, string> = {
        granted: 'Activas',
        denied: 'Bloqueadas',
        notDetermined: 'Sin configurar',
        pending: 'Pendiente',
        unsupported: 'Solo móvil',
    };

    return labels[permissionStatus.value];
});

const statusClass = computed(() => {
    const classes: Record<LocalNotificationPermissionStatus, string> = {
        granted: 'bg-emerald-500/18 text-emerald-200',
        denied: 'bg-rose-500/18 text-rose-200',
        notDetermined: 'bg-amber-500/18 text-amber-200',
        pending: 'bg-sky-500/18 text-sky-200',
        unsupported: 'bg-white/8 text-white/60',
    };

    return classes[permissionStatus.value];
});

function getCsrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function normalizePermissionStatus(status?: string): LocalNotificationPermissionStatus {
    if (status === 'granted' || status === 'denied' || status === 'pending' || status === 'notDetermined') {
        return status;
    }

    return 'unsupported';
}

async function syncLocalNotifications() {
    if (!nativeRuntime.value) {
        return;
    }

    isSyncingNotifications.value = true;

    try {
        const response = await fetch(props.localNotificationsSyncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({}),
        });

        if (!response.ok) {
            throw new Error(`Sync failed with HTTP ${response.status}`);
        }

        const payload = await response.json() as { scheduled: number; cancelled: number; skipped: number; permission?: string };
        permissionStatus.value = normalizePermissionStatus(payload.permission);
        permissionMessage.value = `Sincronizadas ${payload.scheduled} notificaciones, canceladas ${payload.cancelled} y omitidas ${payload.skipped}.`;
    } catch {
        permissionMessage.value = 'No se pudo sincronizar las notificaciones nativas en este momento.';
    } finally {
        isSyncingNotifications.value = false;
    }
}

async function refreshPermissionStatus() {
    if (!nativeRuntime.value) {
        permissionStatus.value = 'unsupported';
        permissionMessage.value = 'Las notificaciones nativas solo funcionan en la build mobile de DRIVX.';
        return;
    }

    try {
        const result = await checkLocalNotificationPermission();
        permissionStatus.value = normalizePermissionStatus(result.status);

        permissionMessage.value = result.status === 'granted'
            ? 'Cada recordatorio manual y cada próximo mantenimiento se programarán como notificación local en este dispositivo.'
            : 'Activa el permiso para que DRIVX programe avisos locales aunque no abras la app.';
    } catch {
        permissionStatus.value = 'unsupported';
        permissionMessage.value = 'No fue posible consultar el estado de notificaciones en este entorno.';
    }
}

async function enableLocalNotifications() {
    if (!nativeRuntime.value) {
        return;
    }

    isRequestingPermission.value = true;

    try {
        const result = await requestLocalNotificationPermission();
        permissionStatus.value = result.granted ? 'granted' : normalizePermissionStatus(result.status);

        if (result.granted) {
            permissionMessage.value = 'Permiso concedido. Sincronizando recordatorios y mantenimientos...';
            await syncLocalNotifications();
        } else {
            permissionMessage.value = 'El permiso fue rechazado. Si ya lo negaste antes, habilítalo desde los ajustes del sistema.';
        }
    } catch {
        permissionMessage.value = 'No fue posible solicitar el permiso de notificaciones.';
    } finally {
        isRequestingPermission.value = false;
    }
}

onMounted(() => {
    void refreshPermissionStatus();
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'DRIVX', href: '/dashboard' },
    { title: 'Configuración', href: '/app-settings' },
];

const links = [
    { title: 'Perfil', description: 'Datos personales y correo', href: '/settings/profile', icon: UserCircle2 },
    { title: 'Contraseña', description: 'Seguridad de acceso', href: '/settings/password', icon: ShieldCheck },
    { title: 'Apariencia', description: 'Tema y preferencias visuales', href: '/settings/appearance', icon: Palette },
    { title: 'Doble factor', description: 'Capa extra de seguridad', href: '/settings/two-factor', icon: Wrench },
];
</script>

<template>
    <Head title="Configuración" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 px-4 py-5">
            <PageHeader
                eyebrow="Control"
                title="Configuración"
                description="Gestiona perfil, seguridad, preferencias de la app y parámetros clave del vehículo actual."
            />

            <div class="space-y-3">
                <Card v-for="link in links" :key="link.href" class="drivx-surface border-white/8 p-0 transition hover:border-white/14">
                    <Link :href="link.href" class="block p-4">
                        <div class="flex items-center gap-4">
                            <div class="flex size-12 items-center justify-center rounded-2xl border border-white/10 bg-white/6">
                                <component :is="link.icon" class="size-5 text-white" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-white">{{ link.title }}</p>
                                <p class="text-sm text-white/50">{{ link.description }}</p>
                            </div>
                            <ChevronRight class="size-4 text-white/30" />
                        </div>
                    </Link>
                </Card>
            </div>

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>Notificaciones nativas</CardTitle>
                    <CardDescription>Activa avisos locales del dispositivo para recordatorios y próximos mantenimientos de DRIVX.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="rounded-[1.5rem] border border-white/8 bg-white/[0.03] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <Smartphone class="size-4 text-white/45" />
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.22em]" :class="statusClass">
                                        {{ statusLabel }}
                                    </span>
                                </div>
                                <p class="text-sm leading-6 text-white/60">{{ permissionMessage }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex gap-3">
                            <button
                                v-if="nativeRuntime && permissionStatus !== 'granted'"
                                type="button"
                                class="drivx-button flex-1"
                                :disabled="isRequestingPermission"
                                @click="enableLocalNotifications"
                            >
                                {{ isRequestingPermission ? 'Solicitando permiso...' : 'Activar notificaciones' }}
                            </button>

                            <button
                                v-if="nativeRuntime && permissionStatus === 'granted'"
                                type="button"
                                class="drivx-button flex-1"
                                :disabled="isSyncingNotifications"
                                @click="syncLocalNotifications"
                            >
                                {{ isSyncingNotifications ? 'Sincronizando...' : 'Sincronizar avisos' }}
                            </button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="drivx-surface border-white/8">
                <CardHeader>
                    <CardTitle>Preferencias de vehículo</CardTitle>
                    <CardDescription>Resumen rápido de moneda, distancia y datos del vehículo actual.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div v-if="!vehicle" class="rounded-[1.5rem] border border-dashed border-white/10 bg-white/[0.03] p-4 text-sm text-white/55">
                        Aún no hay vehículos configurados.
                    </div>
                    <div v-else class="rounded-[1.5rem] border border-white/8 bg-white/[0.03] p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-medium text-white">{{ vehicle.name }}</p>
                                <p class="text-sm text-white/45">{{ vehicle.license_plate || 'Sin matrícula' }}</p>
                            </div>
                            <BellRing class="size-4 text-white/35" />
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-sm text-white/55">
                            <div class="rounded-2xl bg-white/[0.04] px-3 py-2">
                                <p class="text-[0.65rem] uppercase tracking-[0.2em] text-white/35">Moneda</p>
                                <p class="mt-1 font-medium text-white">{{ vehicle.preferred_currency }}</p>
                            </div>
                            <div class="rounded-2xl bg-white/[0.04] px-3 py-2">
                                <p class="text-[0.65rem] uppercase tracking-[0.2em] text-white/35">Distancia</p>
                                <p class="mt-1 font-medium text-white">{{ vehicle.preferred_distance_unit }}</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>