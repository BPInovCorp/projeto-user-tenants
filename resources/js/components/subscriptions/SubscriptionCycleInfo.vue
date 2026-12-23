<script setup lang="ts">
import { computed } from 'vue';
import {
    AlertTriangle,
    Calendar,
    CheckCircle2,
    Clock,
    CreditCard,
    XCircle,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { SubscriptionCycleInfoData } from '@/types';

const props = defineProps<{
    cycle: SubscriptionCycleInfoData | null;
    isOwner: boolean;
}>();

const emit = defineEmits<{
    (e: 'cancel'): void;
}>();

function formatDate(isoString: string | null): string {
    if (!isoString) {
        return '—';
    }

    const date = new Date(isoString);

    return date.toLocaleDateString('pt-PT', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

const statusBadgeClass = computed(() => {
    switch (props.cycle?.status) {
        case 'active':
            return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30';
        case 'trialing':
            return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/30';
        case 'past_due':
            return 'bg-destructive/10 text-destructive border-destructive/30';
        case 'canceled':
            return 'bg-muted text-muted-foreground border-border';
        default:
            return 'bg-muted text-muted-foreground border-border';
    }
});
</script>

<template>
    <div
        v-if="props.cycle"
        class="rounded-xl border border-border bg-card p-6 shadow-xs"
    >
        <div
            class="flex flex-col gap-4 border-b border-border/60 pb-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-3">
                <CreditCard class="size-5 text-primary" />
                <div>
                    <h2 class="text-base font-bold text-card-foreground">
                        Ciclo de Faturação e Estado da Subscrição
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Informação contratual de vigência e renovação periódica.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                    :class="statusBadgeClass"
                >
                    <CheckCircle2
                        v-if="props.cycle.status === 'active'"
                        class="size-3.5"
                    />
                    <Clock
                        v-else-if="props.cycle.status === 'trialing'"
                        class="size-3.5"
                    />
                    <AlertTriangle
                        v-else-if="props.cycle.status === 'past_due'"
                        class="size-3.5"
                    />
                    <XCircle v-else class="size-3.5" />
                    <span>{{ props.cycle.status_label }}</span>
                </span>

                <Button
                    v-if="props.isOwner && !props.cycle.is_canceled"
                    variant="outline"
                    size="sm"
                    class="h-8 text-xs text-destructive hover:bg-destructive/10 hover:text-destructive"
                    @click="emit('cancel')"
                >
                    Cancelar subscrição
                </Button>
            </div>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-1">
                <span class="text-[11px] font-medium text-muted-foreground"
                    >Início do Ciclo Atual</span
                >
                <div
                    class="flex items-center gap-1.5 text-sm font-semibold text-foreground"
                >
                    <Calendar class="size-4 text-muted-foreground" />
                    <span>{{
                        formatDate(props.cycle.current_period_starts_at)
                    }}</span>
                </div>
            </div>

            <div class="space-y-1">
                <span class="text-[11px] font-medium text-muted-foreground">
                    {{
                        props.cycle.on_trial
                            ? 'Termo do Free Trial'
                            : 'Próxima Renovação'
                    }}
                </span>
                <div
                    class="flex items-center gap-1.5 text-sm font-semibold text-foreground"
                >
                    <Clock class="size-4 text-muted-foreground" />
                    <span>{{
                        formatDate(props.cycle.current_period_ends_at)
                    }}</span>
                </div>
            </div>

            <div class="space-y-1">
                <span class="text-[11px] font-medium text-muted-foreground"
                    >Tempo Restante</span
                >
                <p class="text-sm font-bold text-foreground">
                    {{ props.cycle.days_remaining }}
                    {{ props.cycle.days_remaining === 1 ? 'dia' : 'dias' }}
                </p>
            </div>

            <div class="space-y-1">
                <span class="text-[11px] font-medium text-muted-foreground"
                    >Data Efetiva de Término</span
                >
                <p class="text-sm font-medium text-muted-foreground">
                    {{
                        props.cycle.ends_at
                            ? formatDate(props.cycle.ends_at)
                            : 'Renovação Contínua'
                    }}
                </p>
            </div>
        </div>

        <div
            v-if="props.cycle.has_pending_downgrade && props.cycle.pending_plan"
            class="mt-5 rounded-lg border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs text-amber-950 dark:text-amber-200"
        >
            <div class="flex items-center gap-2 font-semibold">
                <Clock class="size-4 text-amber-600 dark:text-amber-400" />
                <span>
                    Downgrade agendado para o
                    {{ props.cycle.pending_plan.name }} ({{
                        props.cycle.pending_plan.formatted_price
                    }}/mês).
                </span>
            </div>
            <p class="mt-1 text-muted-foreground">
                As funcionalidades atuais mantêm-se integralmente ativas até
                {{ formatDate(props.cycle.current_period_ends_at) }}, data em
                que a transição será formalizada.
            </p>
        </div>

        <div
            v-if="props.cycle.is_canceled"
            class="mt-5 rounded-lg border border-destructive/30 bg-destructive/10 p-3.5 text-xs text-destructive"
        >
            <div class="flex items-center gap-2 font-semibold">
                <XCircle class="size-4" />
                <span
                    >Subscrição cancelada em
                    {{ formatDate(props.cycle.canceled_at) }}.</span
                >
            </div>
            <p class="mt-1 opacity-90">
                O acesso aos recursos contratados permanece garantido até
                {{ formatDate(props.cycle.ends_at) }}.
            </p>
        </div>
    </div>
</template>
