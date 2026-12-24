<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { SharedData } from '@/types';

const page = usePage<SharedData>();

const activeTenant = computed(() => page.props.tenantContext?.active ?? null);

const displayName = computed(() => {
    return activeTenant.value?.name || 'Portal Multi-Tenant';
});

const activeLogo = computed(() => {
    return activeTenant.value?.setting?.logo_path || null;
});

const initials = computed(() => {
    const words = displayName.value
        .trim()
        .split(/\s+/)
        .filter((word) => word.length > 0);

    if (words.length === 0) {
        return 'PM';
    }

    if (words.length === 1) {
        return words[0].slice(0, 2).toUpperCase();
    }

    return `${words[0][0]}${words[words.length - 1][0]}`.toUpperCase();
});
</script>

<template>
    <div
        v-if="activeLogo"
        class="flex aspect-square size-8 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-card"
    >
        <img
            :src="activeLogo"
            :alt="displayName"
            class="size-full object-contain p-0.5"
        />
    </div>
    <div
        v-else
        class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md border border-border/50 bg-white text-xs font-bold text-neutral-950"
    >
        {{ initials }}
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">
            {{ displayName }}
        </span>
    </div>
</template>
