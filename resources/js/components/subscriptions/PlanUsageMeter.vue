<script setup lang="ts">
import { computed } from 'vue';
import { AlertCircle, Infinity as InfinityIcon, Users } from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        currentUsers: number;
        maxUsers: number | null;
        isUnlimited?: boolean;
    }>(),
    {
        isUnlimited: false,
    },
);

const unlimited = computed(() => props.isUnlimited || props.maxUsers === null);

const percentage = computed(() => {
    if (unlimited.value || !props.maxUsers || props.maxUsers <= 0) {
        return 0;
    }

    return Math.min(
        100,
        Math.round((props.currentUsers / props.maxUsers) * 100),
    );
});

const isLimitReached = computed(() => {
    if (unlimited.value || !props.maxUsers) {
        return false;
    }

    return props.currentUsers >= props.maxUsers;
});

const progressClass = computed(() => {
    if (unlimited.value) {
        return 'w-full bg-emerald-500';
    }

    if (percentage.value >= 100) {
        return 'w-full bg-destructive';
    }
    if (percentage.value >= 90) {
        return 'w-11/12 bg-amber-500';
    }
    if (percentage.value >= 80) {
        return 'w-4/5 bg-amber-500';
    }
    if (percentage.value >= 70) {
        return 'w-8/12 bg-emerald-500';
    }
    if (percentage.value >= 60) {
        return 'w-3/5 bg-emerald-500';
    }
    if (percentage.value >= 50) {
        return 'w-1/2 bg-emerald-500';
    }
    if (percentage.value >= 40) {
        return 'w-2/5 bg-emerald-500';
    }
    if (percentage.value >= 30) {
        return 'w-4/12 bg-emerald-500';
    }
    if (percentage.value >= 20) {
        return 'w-1/5 bg-emerald-500';
    }
    if (percentage.value >= 10) {
        return 'w-2/12 bg-emerald-500';
    }
    if (percentage.value > 0) {
        return 'w-1/12 bg-emerald-500';
    }

    return 'w-0 bg-emerald-500';
});
</script>

<template>
    <div class="rounded-xl border border-border bg-card p-4 shadow-xs">
        <div class="mb-2.5 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Users class="size-4 text-primary" />
                <span class="text-xs font-semibold text-card-foreground">
                    Utilização de Membros da Organização
                </span>
            </div>

            <div class="flex items-center gap-1.5 text-xs">
                <span
                    v-if="unlimited"
                    class="inline-flex items-center gap-1 font-semibold text-emerald-600 dark:text-emerald-400"
                >
                    <InfinityIcon class="size-3.5" />
                    <span>{{ props.currentUsers }} membros (Ilimitado)</span>
                </span>
                <span v-else class="font-medium text-muted-foreground">
                    <strong class="font-bold text-foreground">{{
                        props.currentUsers
                    }}</strong>
                    de {{ props.maxUsers }} utilizados
                </span>

                <span
                    v-if="isLimitReached"
                    class="ml-2 inline-flex items-center gap-1 rounded-full bg-destructive/10 px-2 py-0.5 text-[10px] font-bold text-destructive"
                >
                    <AlertCircle class="size-3" />
                    Limite atingido
                </span>
            </div>
        </div>

        <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
            <div
                class="h-full rounded-full transition-all duration-500 ease-out"
                :class="progressClass"
            />
        </div>
    </div>
</template>
