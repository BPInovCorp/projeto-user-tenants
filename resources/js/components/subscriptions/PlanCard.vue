<script setup lang="ts">
import { computed } from 'vue';
import {
    ArrowDownRight,
    ArrowUpRight,
    Check,
    Clock,
    Infinity as InfinityIcon,
    Lock,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { BillingPlanItem } from '@/types';

const props = withDefaults(
    defineProps<{
        plan: BillingPlanItem;
        isOwner: boolean;
        isSubscriptionCanceled?: boolean;
    }>(),
    {
        isSubscriptionCanceled: false,
    },
);

const emit = defineEmits<{
    (e: 'upgrade', plan: BillingPlanItem): void;
    (e: 'downgrade', plan: BillingPlanItem): void;
}>();

const featureLabels: Record<string, string> = {
    advanced_branding: 'Personalização Avançada de Branding',
    audit_logs: 'Histórico e Logs de Auditoria',
    api_access: 'Acesso Total à API REST',
    priority_support: 'Suporte Técnico Prioritário',
    export_reports: 'Exportação Avançada de Relatórios',
};

const cardBorderClass = computed(() => {
    if (props.plan.is_current) {
        return 'border-primary bg-primary/5 ring-2 ring-primary/20';
    }

    if (props.plan.is_pending_downgrade) {
        return 'border-amber-500/50 bg-amber-500/5 ring-1 ring-amber-500/20';
    }

    return 'border-border bg-card hover:border-border/80';
});
</script>

<template>
    <div
        class="flex flex-col justify-between rounded-2xl border p-6 shadow-xs transition-all"
        :class="cardBorderClass"
    >
        <div class="space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 class="text-lg font-bold text-card-foreground">
                        {{ props.plan.name }}
                    </h3>
                    <p
                        v-if="props.plan.description"
                        class="mt-1 line-clamp-2 text-xs text-muted-foreground"
                    >
                        {{ props.plan.description }}
                    </p>
                </div>

                <span
                    v-if="props.plan.is_current"
                    class="inline-flex items-center gap-1 rounded-full bg-primary px-2.5 py-0.5 text-xs font-semibold text-primary-foreground shadow-xs"
                >
                    <Check class="size-3" />
                    Plano Atual
                </span>

                <span
                    v-else-if="props.plan.is_pending_downgrade"
                    class="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-600 dark:text-amber-400"
                >
                    <Clock class="size-3" />
                    Agendado
                </span>
            </div>

            <div class="flex items-baseline gap-1 pt-2">
                <span
                    class="text-3xl font-extrabold tracking-tight text-foreground"
                >
                    {{ props.plan.formatted_price }}
                </span>
                <span class="text-xs font-medium text-muted-foreground">
                    /
                    {{
                        props.plan.billing_period === 'monthly'
                            ? 'mês'
                            : props.plan.billing_period
                    }}
                </span>
            </div>

            <div
                class="space-y-2 rounded-lg border border-border/60 bg-muted/30 p-3 text-xs"
            >
                <div
                    class="flex items-center gap-2 font-medium text-foreground"
                >
                    <Users class="size-4 text-muted-foreground" />
                    <span
                        v-if="props.plan.is_unlimited_users"
                        class="inline-flex items-center gap-1 font-semibold text-emerald-600 dark:text-emerald-400"
                    >
                        <InfinityIcon class="size-3.5" />
                        Utilizadores ilimitados
                    </span>
                    <span v-else>
                        Até
                        <strong>{{ props.plan.max_users }}</strong> utilizadores
                        incluídos
                    </span>
                </div>
            </div>

            <div class="space-y-2 pt-2">
                <span
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Funcionalidades incluídas
                </span>
                <ul class="space-y-2 text-xs">
                    <li
                        v-for="feature in props.plan.features"
                        :key="feature"
                        class="flex items-center gap-2 text-foreground"
                    >
                        <Check
                            class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                        />
                        <span>{{ featureLabels[feature] ?? feature }}</span>
                    </li>
                    <li
                        v-if="props.plan.features.length === 0"
                        class="text-muted-foreground italic"
                    >
                        Funcionalidades essenciais de base
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-8 border-t border-border/60 pt-4">
            <div v-if="props.plan.is_current">
                <Button
                    disabled
                    variant="outline"
                    class="w-full text-xs font-semibold"
                >
                    <ShieldCheck class="mr-1 size-3.5 text-primary" />
                    Plano Ativo
                </Button>
            </div>

            <div v-else-if="props.plan.is_pending_downgrade">
                <Button
                    disabled
                    variant="outline"
                    class="w-full text-xs font-semibold text-amber-600 dark:text-amber-400"
                >
                    <Clock class="mr-1 size-3.5" />
                    Transição Agendada
                </Button>
            </div>

            <div v-else-if="props.isSubscriptionCanceled">
                <Button
                    disabled
                    variant="outline"
                    class="w-full gap-1.5 text-xs text-muted-foreground"
                >
                    <Lock class="size-3.5" />
                    <span>Subscrição Cancelada</span>
                </Button>
            </div>

            <div v-else-if="props.plan.is_upgrade && props.isOwner">
                <Button
                    class="w-full gap-1.5 text-xs font-semibold"
                    @click="emit('upgrade', props.plan)"
                >
                    <span>Fazer Upgrade</span>
                    <ArrowUpRight class="size-3.5" />
                </Button>
            </div>

            <div v-else-if="props.plan.is_downgrade && props.isOwner">
                <Button
                    variant="outline"
                    class="w-full gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground"
                    @click="emit('downgrade', props.plan)"
                >
                    <span>Agendar Downgrade</span>
                    <ArrowDownRight class="size-3.5" />
                </Button>
            </div>

            <div v-else>
                <Button
                    disabled
                    variant="ghost"
                    class="w-full text-xs text-muted-foreground"
                >
                    Apenas Proprietário
                </Button>
            </div>
        </div>
    </div>
</template>
