<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ArrowRight, ImagePlus, Palette, Sparkles } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { route } from '@/lib/route';
import type { BrandingData } from '@/types';

const props = defineProps<{
    tenantName: string;
    branding: BrandingData;
}>();

const previewUrl = ref<string | null>(props.branding.logo_path || null);
const fileSizeError = ref<string | null>(null);

const form = useForm({
    _method: 'put',
    primary_color: props.branding.primary_color || '#10b981',
    secondary_color: props.branding.secondary_color || '#0f172a',
    logo: null as File | null,
});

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

function submitBranding(): void {
    form.post(route('onboarding.branding.update'), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
        <div
            class="mb-6 flex items-start justify-between border-b border-border/60 pb-4"
        >
            <div>
                <div class="flex items-center gap-2">
                    <Palette class="size-5 text-primary" />
                    <h2 class="text-lg font-bold text-card-foreground">
                        Passo 1: Identidade e Branding
                    </h2>
                </div>
                <p class="mt-1 text-xs text-muted-foreground">
                    Personalize a assinatura visual da organização
                    <strong class="text-foreground">{{
                        props.tenantName
                    }}</strong>
                    para o backoffice e comunicações.
                </p>
            </div>
            <span
                class="rounded-md bg-muted px-2 py-1 text-xs font-semibold text-muted-foreground"
            >
                Etapa 1 de 3
            </span>
        </div>

        <form @submit.prevent="submitBranding" class="space-y-6">
            <div class="space-y-3">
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
                        @click="applyPreset(palette.primary, palette.secondary)"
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
                            placeholder="#10b981"
                            class="font-mono uppercase"
                            required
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
                            placeholder="#0f172a"
                            class="font-mono uppercase"
                            required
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

            <div class="space-y-2">
                <Label for="logo_file"
                    >Logótipo da Organização (Opcional)</Label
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
                            id="logo_file"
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

            <div
                class="flex items-center justify-between border-t border-border/60 pt-4"
            >
                <span
                    class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Sparkles class="size-3.5 text-primary" />
                    As cores são independentes e isoladas para este tenant.
                </span>

                <Button
                    type="submit"
                    class="inline-flex items-center gap-2"
                    :disabled="form.processing"
                >
                    <span>Guardar e avançar para equipa</span>
                    <ArrowRight class="size-4" />
                </Button>
            </div>
        </form>
    </div>
</template>
