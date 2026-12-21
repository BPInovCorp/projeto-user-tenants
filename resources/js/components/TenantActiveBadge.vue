<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Building2, ShieldCheck } from '@lucide/vue';
import type { SharedData } from '@/types';

const page = usePage<SharedData>();

const activeTenant = computed(() => page.props.tenant?.active ?? null);
</script>

<template>
    <div
        v-if="activeTenant"
        class="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-2.5 py-1 text-xs font-medium text-card-foreground shadow-xs"
    >
        <span class="flex size-2 rounded-full bg-emerald-500" />
        <Building2 class="size-3.5 text-muted-foreground" />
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
