<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Bell,
    Building2,
    Check,
    Globe,
    ImagePlus,
    Palette,
    Save,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { route } from '@/lib/route';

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
        logo_path?: string | null;
        primary_color?: string;
        secondary_color?: string;
        notifications_enabled: boolean;
        preferences: {
            compact_sidebar?: boolean;
            [key: string]: unknown;
        } | null;
    };
}>();

const previewUrl = ref<string | null>(props.setting.logo_path || null);
const fileSizeError = ref<string | null>(null);

const presetPalettes = [
    {
        label: 'Esmeralda',
        primary: '#10b981',
        secondary: '#0f172a',
        bgClass: 'bg-emerald-500',
    },
    {
        label: 'Índigo',
        primary: '#6366f1',
        secondary: '#1e1b4b',
        bgClass: 'bg-indigo-500',
    },
    {
        label: 'Azul Oceano',
        primary: '#0284c7',
        secondary: '#082f49',
        bgClass: 'bg-sky-600',
    },
    {
        label: 'Violeta',
        primary: '#8b5cf6',
        secondary: '#2e1065',
        bgClass: 'bg-violet-500',
    },
    {
        label: 'Âmbar',
        primary: '#f59e0b',
        secondary: '#451a03',
        bgClass: 'bg-amber-500',
    },
    {
        label: 'Grafite',
        primary: '#475569',
        secondary: '#020617',
        bgClass: 'bg-slate-600',
    },
];

const form = useForm({
    _method: 'put',
    timezone: props.setting.timezone,
    locale: props.setting.locale,
    date_format: props.setting.date_format,
    theme: props.setting.theme,
    primary_color: props.setting.primary_color || '#10b981',
    secondary_color: props.setting.secondary_color || '#0f172a',
    logo: null as File | null,
    notifications_enabled: Boolean(props.setting.notifications_enabled),
    preferences: {
        compact_sidebar: Boolean(props.setting.preferences?.compact_sidebar),
    },
});

function applyPreset(primary: string, secondary: string): void {
    form.primary_color = primary;
    form.secondary_color = secondary;
}

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    fileSizeError.value = null;

    if (!file) {
        form.logo = null;
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        fileSizeError.value =
            'A imagem excede o tamanho máximo permitido de 2 MB.';
        form.logo = null;
        target.value = '';
        return;
    }

    form.logo = file;
    previewUrl.value = URL.createObjectURL(file);
}

function submitSettings(): void {
    form.post(route('tenant.settings.update'), {
        forceFormData: true,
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
                            class="flex h-9 w-full rounded-md border border-input bg-neutral-900 px-3 py-1 text-sm text-neutral-100 shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none dark:bg-neutral-900 dark:text-neutral-100"
                        >
                            <option
                                value="pt_PT"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Português (pt_PT)
                            </option>
                            <option
                                value="en"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Inglês (en)
                            </option>
                            <option
                                value="es"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Espanhol (es)
                            </option>
                            <option
                                value="fr"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Francês (fr)
                            </option>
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
                            class="flex h-9 w-full rounded-md border border-input bg-neutral-900 px-3 py-1 text-sm text-neutral-100 shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none dark:bg-neutral-900 dark:text-neutral-100"
                        >
                            <option
                                value="d/m/Y"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                DD/MM/AAAA (d/m/Y)
                            </option>
                            <option
                                value="Y-m-d"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                AAAA-MM-DD (Y-m-d)
                            </option>
                            <option
                                value="m/d/Y"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                MM/DD/AAAA (m/d/Y)
                            </option>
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

            <div
                class="space-y-5 rounded-xl border border-border bg-card p-6 shadow-xs"
            >
                <div
                    class="flex items-center gap-2 border-b border-border/60 pb-3"
                >
                    <Palette class="size-4 text-primary" />
                    <h2 class="text-base font-semibold text-card-foreground">
                        Identidade e Branding
                    </h2>
                </div>

                <div class="space-y-2">
                    <Label for="settings_logo_file"
                        >Logótipo da Organização</Label
                    >
                    <div
                        class="flex flex-col gap-4 rounded-xl border border-dashed border-border bg-muted/20 p-4 sm:flex-row sm:items-center"
                    >
                        <div
                            class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-card"
                        >
                            <img
                                v-if="previewUrl"
                                :src="previewUrl"
                                alt="Pré-visualização do logótipo"
                                class="size-full object-contain p-1"
                            />
                            <ImagePlus
                                v-else
                                class="size-6 text-muted-foreground"
                            />
                        </div>

                        <div class="flex-1 space-y-1.5">
                            <input
                                id="settings_logo_file"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full cursor-pointer text-xs text-muted-foreground file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-border file:bg-secondary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-secondary-foreground hover:file:bg-secondary/80"
                                @change="onFileChange"
                            />
                            <p class="text-[11px] text-muted-foreground">
                                Formatos suportados: PNG, JPG ou WebP. Tamanho
                                máximo: 2 MB (máx. 2048x2048 px).
                            </p>
                            <p
                                v-if="fileSizeError"
                                class="text-xs text-destructive"
                            >
                                {{ fileSizeError }}
                            </p>
                            <p
                                v-if="form.errors.logo"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.logo }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <Label class="text-xs font-medium text-muted-foreground">
                        Paletas Corporativas Recomendadas
                    </Label>
                    <div
                        class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6"
                    >
                        <button
                            v-for="palette in presetPalettes"
                            :key="palette.label"
                            type="button"
                            class="flex flex-col items-center gap-1.5 rounded-lg border border-border/70 p-2.5 text-center transition-all hover:border-primary/60 hover:bg-accent/40"
                            :class="{
                                'border-primary bg-accent/60 ring-2 ring-primary/20':
                                    form.primary_color === palette.primary,
                            }"
                            @click="
                                applyPreset(palette.primary, palette.secondary)
                            "
                        >
                            <span
                                class="size-6 rounded-full shadow-xs"
                                :class="palette.bgClass"
                            />
                            <span class="text-xs font-medium text-foreground">{{
                                palette.label
                            }}</span>
                            <span
                                class="font-mono text-[10px] text-muted-foreground"
                                >{{ palette.primary }}</span
                            >
                        </button>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="primary_color"
                            >Cor Primária (Hexadecimal)</Label
                        >
                        <div class="flex items-center gap-2">
                            <Input
                                id="primary_color"
                                v-model="form.primary_color"
                                type="text"
                                class="font-mono uppercase"
                            />
                            <input
                                v-model="form.primary_color"
                                type="color"
                                class="size-9 shrink-0 cursor-pointer rounded-md border border-input bg-transparent p-0.5"
                            />
                        </div>
                        <p
                            v-if="form.errors.primary_color"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.primary_color }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="secondary_color"
                            >Cor Secundária (Hexadecimal)</Label
                        >
                        <div class="flex items-center gap-2">
                            <Input
                                id="secondary_color"
                                v-model="form.secondary_color"
                                type="text"
                                class="font-mono uppercase"
                            />
                            <input
                                v-model="form.secondary_color"
                                type="color"
                                class="size-9 shrink-0 cursor-pointer rounded-md border border-input bg-transparent p-0.5"
                            />
                        </div>
                        <p
                            v-if="form.errors.secondary_color"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.secondary_color }}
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
                            class="flex h-9 w-full rounded-md border border-input bg-neutral-900 px-3 py-1 text-sm text-neutral-100 shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none dark:bg-neutral-900 dark:text-neutral-100"
                        >
                            <option
                                value="system"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Seguir sistema
                            </option>
                            <option
                                value="light"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Claro
                            </option>
                            <option
                                value="dark"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Escuro
                            </option>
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
