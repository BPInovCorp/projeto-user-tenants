<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Bell,
    Building2,
    Check,
    Globe,
    Palette,
    Save,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

declare function route(
    name: string,
    params?: Record<string, unknown> | (string | number)[],
): string;

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: '/dashboard',
            },
            {
                title: 'Tenants',
                href: '/tenants',
            },
            {
                title: 'Configurações',
                href: '/tenant/settings',
            },
        ],
    },
});

const props = defineProps<{
    tenant: {
        id: number;
        name: string;
        slug: string;
        is_active: boolean;
    };
    setting: {
        id: number;
        timezone: string;
        locale: string;
        date_format: string;
        theme: string;
        notifications_enabled: boolean;
        preferences: {
            compact_sidebar?: boolean;
            [key: string]: unknown;
        } | null;
    };
}>();

const form = useForm({
    timezone: props.setting.timezone,
    locale: props.setting.locale,
    date_format: props.setting.date_format,
    theme: props.setting.theme,
    notifications_enabled: Boolean(props.setting.notifications_enabled),
    preferences: {
        compact_sidebar: Boolean(props.setting.preferences?.compact_sidebar),
    },
});

function submitSettings(): void {
    form.put(route('tenant.settings.update'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`Configurações - ${props.tenant.name}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <Link
                    :href="route('tenants.index')"
                    class="rounded-lg border border-border p-2 text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    <ArrowLeft class="size-4" />
                </Link>
                <div>
                    <div class="flex items-center gap-2">
                        <Building2 class="size-5 text-muted-foreground" />
                        <h1
                            class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >
                            {{ props.tenant.name }}
                        </h1>
                    </div>
                    <p class="font-mono text-xs text-muted-foreground">
                        Identificador único: {{ props.tenant.slug }}
                    </p>
                </div>
            </div>

            <div
                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
            >
                <span class="flex size-2 rounded-full bg-emerald-500" />
                <span>Tenant ativo</span>
            </div>
        </div>

        <form @submit.prevent="submitSettings" class="space-y-6">
            <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
                <div
                    class="mb-4 flex items-center gap-2 border-b border-border/60 pb-3"
                >
                    <Globe class="size-4 text-primary" />
                    <h2 class="text-base font-semibold text-card-foreground">
                        Regionalização e Idioma
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5">
                        <Label for="timezone">Fuso horário</Label>
                        <Input
                            id="timezone"
                            v-model="form.timezone"
                            type="text"
                            required
                        />
                        <p
                            v-if="form.errors.timezone"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.timezone }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="locale">Idioma predefinido</Label>
                        <select
                            id="locale"
                            v-model="form.locale"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="pt_PT">Português (pt_PT)</option>
                            <option value="en">Inglês (en)</option>
                            <option value="es">Espanhol (es)</option>
                            <option value="fr">Francês (fr)</option>
                        </select>
                        <p
                            v-if="form.errors.locale"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.locale }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="date_format">Formato de data</Label>
                        <select
                            id="date_format"
                            v-model="form.date_format"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="d/m/Y">DD/MM/AAAA (d/m/Y)</option>
                            <option value="Y-m-d">AAAA-MM-DD (Y-m-d)</option>
                            <option value="m/d/Y">MM/DD/AAAA (m/d/Y)</option>
                        </select>
                        <p
                            v-if="form.errors.date_format"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.date_format }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
                <div
                    class="mb-4 flex items-center gap-2 border-b border-border/60 pb-3"
                >
                    <Palette class="size-4 text-primary" />
                    <h2 class="text-base font-semibold text-card-foreground">
                        Aparência e Interface
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="theme">Tema visual</Label>
                        <select
                            id="theme"
                            v-model="form.theme"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="system">Seguir sistema</option>
                            <option value="light">Claro</option>
                            <option value="dark">Escuro</option>
                        </select>
                        <p
                            v-if="form.errors.theme"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.theme }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3 pt-6">
                        <input
                            id="compact_sidebar"
                            v-model="form.preferences.compact_sidebar"
                            type="checkbox"
                            class="size-4 rounded border-input text-primary focus:ring-primary"
                        />
                        <Label
                            for="compact_sidebar"
                            class="cursor-pointer text-sm font-normal"
                        >
                            Barra lateral compactada por defeito
                        </Label>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
                <div
                    class="mb-4 flex items-center gap-2 border-b border-border/60 pb-3"
                >
                    <Bell class="size-4 text-primary" />
                    <h2 class="text-base font-semibold text-card-foreground">
                        Comunicações e Alertas
                    </h2>
                </div>

                <div class="flex items-center gap-3">
                    <input
                        id="notifications_enabled"
                        v-model="form.notifications_enabled"
                        type="checkbox"
                        class="size-4 rounded border-input text-primary focus:ring-primary"
                    />
                    <Label
                        for="notifications_enabled"
                        class="cursor-pointer text-sm font-normal"
                    >
                        Receber notificações de sistema para este tenant
                    </Label>
                </div>
                <p
                    v-if="form.errors.notifications_enabled"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.notifications_enabled }}
                </p>
            </div>

            <div class="flex items-center justify-end gap-3">
                <span
                    v-if="form.recentlySuccessful"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                >
                    <Check class="size-4" />
                    Preferências guardadas com sucesso!
                </span>

                <Button
                    type="submit"
                    class="inline-flex items-center gap-2"
                    :disabled="form.processing"
                >
                    <Save class="size-4" />
                    <span>Guardar preferências</span>
                </Button>
            </div>
        </form>
    </div>
</template>
