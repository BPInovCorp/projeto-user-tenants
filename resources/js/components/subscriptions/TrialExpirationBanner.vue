<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, ArrowRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { SharedData } from '@/types';

declare function route(
    name: string,
    params?: Record<string, unknown> | (string | number)[],
): string;

const page = usePage<SharedData>();

const activeTenant = computed(() => page.props.tenant?.active);
const subscription = computed(() => activeTenant.value?.subscription);

const shouldShowBanner = computed(() => {
    return Boolean(
        subscription.value?.is_trial_expiring_soon &&
        subscription.value?.on_trial &&
        subscription.value?.trial_days_remaining > 0,
    );
});

const daysRemaining = computed(
    () => subscription.value?.trial_days_remaining ?? 0,
);
</script>

<template>
    <div
        v-if="shouldShowBanner"
        class="border-b border-amber-500/30 bg-amber-500/10 px-4 py-2 text-amber-950 dark:text-amber-200"
    >
        <div
            class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-2 text-xs sm:flex-row sm:items-center"
        >
            <div class="flex items-center gap-2">
                <AlertTriangle
                    class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                />
                <span>
                    O seu período experimental termina em breve
                    <strong class="font-bold"
                        >({{ daysRemaining }}
                        {{
                            daysRemaining === 1
                                ? 'dia restante'
                                : 'dias restantes'
                        }})</strong
                    >. Atualize o plano para manter o acesso ininterrupto.
                </span>
            </div>

            <Button
                as-child
                size="sm"
                variant="outline"
                class="h-7 border-amber-600/40 bg-background/80 text-xs font-semibold hover:bg-amber-500/20"
            >
                <Link :href="route('tenants.index')">
                    <span>Ver Planos</span>
                    <ArrowRight class="ml-1 size-3" />
                </Link>
            </Button>
        </div>
    </div>
</template>
