<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { BellRing, CarFront, ShieldCheck } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();
</script>

<template>
    <Head title="Iniciar sesión" />

    <div class="relative min-h-svh overflow-hidden bg-background px-4 py-6 sm:px-6">
        <div class="pointer-events-none absolute inset-0 opacity-80">
            <div class="absolute left-[-5rem] top-[-3rem] h-40 w-40 rounded-full bg-primary/20 blur-3xl" />
            <div class="absolute right-[-4rem] top-24 h-48 w-48 rounded-full bg-sky-400/12 blur-3xl" />
            <div class="absolute inset-x-0 bottom-0 h-48 bg-[linear-gradient(180deg,rgba(6,1,10,0),rgba(6,1,10,0.94))]" />
        </div>

        <div class="relative mx-auto flex min-h-[calc(100svh-3rem)] w-full max-w-md flex-col justify-center gap-5">
            <div class="space-y-4 px-1">
                <div class="inline-flex items-center gap-3 rounded-full border border-white/10 bg-white/[0.04] px-4 py-2 text-sm text-white/80 backdrop-blur">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/[0.06]">
                        <AppLogoIcon class="size-5 fill-current text-white" />
                    </div>
                    <div>
                        <p class="text-[0.68rem] font-semibold uppercase tracking-[0.28em] text-white/45">DRIVX</p>
                        <p class="text-sm font-medium text-white">Control total de tu vehículo</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <p class="text-[0.68rem] font-semibold uppercase tracking-[0.32em] text-primary/80">Bienvenido de vuelta</p>
                    <h1 class="max-w-sm text-4xl font-semibold leading-tight text-white">
                        Entra a tu garage y mantén todo bajo control.
                    </h1>
                    <p class="max-w-sm text-sm leading-6 text-white/55">
                        Combustible, mantenimientos, gastos y recordatorios en una sola app pensada para móvil.
                    </p>
                </div>
            </div>

            <div class="drivx-surface rounded-[2rem] border border-white/8 p-5 shadow-[0_24px_80px_rgba(0,0,0,0.45)] sm:p-6">
                <div class="mb-5 grid grid-cols-3 gap-2">
                    <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.04] p-3 text-center">
                        <CarFront class="mx-auto size-4 text-primary" />
                        <p class="mt-2 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/40">Garage</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.04] p-3 text-center">
                        <BellRing class="mx-auto size-4 text-sky-300" />
                        <p class="mt-2 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/40">Avisos</p>
                    </div>
                    <div class="rounded-[1.25rem] border border-white/8 bg-white/[0.04] p-3 text-center">
                        <ShieldCheck class="mx-auto size-4 text-emerald-300" />
                        <p class="mt-2 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-white/40">Seguro</p>
                    </div>
                </div>

                <div v-if="status" class="mb-4 rounded-[1.2rem] border border-emerald-400/15 bg-emerald-400/10 px-4 py-3 text-sm font-medium text-emerald-200">
                    {{ status }}
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="email" class="text-white/75">Correo electrónico</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="email"
                            placeholder="tu@correo.com"
                            class="drivx-input h-12 rounded-[1rem] border-white/8 bg-white/[0.03] text-white placeholder:text-white/30"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-3">
                            <Label for="password" class="text-white/75">Contraseña</Label>
                            <TextLink
                                v-if="canResetPassword"
                                :href="request()"
                                class="text-sm text-primary hover:text-primary/80"
                                :tabindex="5"
                            >
                                ¿La olvidaste?
                            </TextLink>
                        </div>
                        <Input
                            id="password"
                            type="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Tu contraseña"
                            class="drivx-input h-12 rounded-[1rem] border-white/8 bg-white/[0.03] text-white placeholder:text-white/30"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="flex items-center justify-between gap-4 rounded-[1rem] border border-white/8 bg-white/[0.03] px-4 py-3">
                        <Label for="remember" class="flex items-center gap-3 text-sm text-white/70">
                            <Checkbox id="remember" name="remember" :tabindex="3" />
                            <span>Mantener sesión iniciada</span>
                        </Label>
                    </div>

                    <Button
                        type="submit"
                        class="drivx-button mt-1 h-12 w-full rounded-[1rem] text-sm font-semibold"
                        :tabindex="4"
                        :disabled="processing"
                        data-test="login-button"
                    >
                        <Spinner v-if="processing" />
                        <span>{{ processing ? 'Entrando...' : 'Entrar a DRIVX' }}</span>
                    </Button>

                    <p class="text-center text-sm leading-6 text-white/45">
                        Tu historial, próximos servicios y gastos quedan sincronizados en una sola vista.
                    </p>

                    <div v-if="canRegister" class="text-center text-sm text-white/55">
                        ¿Todavía no tienes cuenta?
                        <TextLink :href="register()" :tabindex="5" class="text-primary hover:text-primary/80">
                            Crear cuenta
                        </TextLink>
                    </div>
                </Form>
            </div>

            <div class="flex items-center justify-center gap-2 text-xs uppercase tracking-[0.24em] text-white/28">
                <span class="h-px w-8 bg-white/10" />
                <span>Móvil primero</span>
                <span class="h-px w-8 bg-white/10" />
            </div>
        </div>
    </div>
</template>
