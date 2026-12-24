<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Building2, ShieldCheck } from '@lucide/vue';
import type { SharedData } from '@/types';

const page = usePage<SharedData>();

const activeTenant = computed(() => page.props.tenantContext?.active ?? null);

const brandDotClass = computed(() => {
    switch (activeTenant.value?.setting?.primary_color?.toLowerCase()) {
        case '#6366f1':
            return 'bg-indigo-500';
        case '#0284c7':
            return 'bg-sky-600';
        case '#8b5cf6':
            return 'bg-violet-500';
        case '#f59e0b':
            return 'bg-amber-500';
        case '#475569':
            return 'bg-slate-500';
        default:
            return 'bg-emerald-500';
    }
});

const brandBorderClass = computed(() => {
    switch (activeTenant.value?.setting?.primary_color?.toLowerCase()) {
        case '#6366f1':
            return 'border-indigo-500/40';
        case '#0284c7':
            return 'border-sky-600/40';
        case '#8b5cf6':
            return 'border-violet-500/40';
        case '#f59e0b':
            return 'border-amber-500/40';
        case '#475569':
            return 'border-slate-500/40';
        default:
            return 'border-emerald-500/40';
    }
});
</script>

<template>
    <div
        v-if="activeTenant"
        class="inline-flex items-center gap-2 rounded-lg border bg-card px-2.5 py-1 text-xs font-medium text-card-foreground shadow-xs"
        :class="brandBorderClass"
    >
        <span class="flex size-2 rounded-full" :class="brandDotClass" />
        <img
            v-if="activeTenant.setting?.logo_path"
            :src="activeTenant.setting.logo_path"
            :alt="activeTenant.name"
            class="size-4 shrink-0 rounded-sm object-contain"
        />
        <Building2 v-else class="size-3.5 text-muted-foreground" />
        <span class="max-w-[120px] truncate sm:max-w-[160px]">{{
            activeTenant.name
        }}</span>
        <span
            v-if="activeTenant.role_label"
            class="inline-flex items-center gap-1 rounded-md bg-muted px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground"
        >
            <ShieldCheck
                v-if="activeTenant.is_owner"
                class="size-3 text-emerald-600 dark:text-emerald-400"
            />
            {{ activeTenant.role_label }}
        </span>
    </div>
    <div
        v-else
        class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-border px-2.5 py-1 text-xs text-muted-foreground"
    >
        <span class="flex size-2 rounded-full bg-amber-500" />
        <span>Nenhum tenant ativo</span>
    </div>
</template>
