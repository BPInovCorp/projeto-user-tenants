<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    Clock,
    CreditCard,
    HardDrive,
    History,
    ListChecks,
    Lock,
    Plus,
    Settings,
    Sparkles,
    Users,
} from '@lucide/vue';
import PlanUsageMeter from '@/components/subscriptions/PlanUsageMeter.vue';
import { Button } from '@/components/ui/button';
import { route } from '@/lib/route';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

type DashboardMetrics = {
    tenant: {
        id: number;
        name: string;
        slug: string;
        logo_path: string | null;
        is_owner: boolean;
        role_label: string | null;
    };
    subscription: {
        plan_name: string;
        plan_slug: string | null;
        formatted_price: string;
        status: string;
        status_label: string;
        on_trial: boolean;
        trial_days_remaining: number;
        is_trial_expiring_soon: boolean;
        is_canceled: boolean;
        has_pending_downgrade: boolean;
        pending_plan_name: string | null;
        days_remaining: number;
        current_period_ends_at: string | null;
        ends_at: string | null;
    } | null;
    usage: {
        current_users: number;
        max_users: number | null;
        is_unlimited_users: boolean;
        can_add_user: boolean;
        storage_used_mb: number;
        max_storage_mb: number;
    };
    features: {
        key: string;
        label: string;
        description: string;
        enabled: boolean;
    }[];
    onboarding: {
        current_step: string;
        is_completed: boolean;
        completed_items: number;
        total_items: number;
        progress_percentage: number;
    };
    recent_audit_logs: {
        id: number;
        action: string;
        action_label: string;
        from_plan_name: string | null;
        to_plan_name: string | null;
        prorated_amount: string;
        created_at_formatted: string | null;
    }[];
};

const props = defineProps<{
    hasActiveTenant: boolean;
    canCreateTenant: boolean;
    metrics: DashboardMetrics | null;
}>();

const storagePercentage = computed(() => {
    const usage = props.metrics?.usage;

    if (!usage || usage.max_storage_mb <= 0) {
        return 0;
    }

    return Math.min(
        100,
        Math.round((usage.storage_used_mb / usage.max_storage_mb) * 100),
    );
});

const storageBarClass = computed(() => {
    if (storagePercentage.value >= 100) {
        return 'w-full bg-destructive';
    }
    if (storagePercentage.value >= 90) {
        return 'w-11/12 bg-amber-500';
    }
    if (storagePercentage.value >= 80) {
        return 'w-4/5 bg-amber-500';
    }
    if (storagePercentage.value >= 70) {
        return 'w-8/12 bg-emerald-500';
    }
    if (storagePercentage.value >= 60) {
        return 'w-3/5 bg-emerald-500';
    }
    if (storagePercentage.value >= 50) {
        return 'w-1/2 bg-emerald-500';
    }
    if (storagePercentage.value >= 40) {
        return 'w-2/5 bg-emerald-500';
    }
    if (storagePercentage.value >= 30) {
        return 'w-4/12 bg-emerald-500';
    }
    if (storagePercentage.value >= 20) {
        return 'w-1/5 bg-emerald-500';
    }
    if (storagePercentage.value >= 10) {
        return 'w-2/12 bg-emerald-500';
    }
    if (storagePercentage.value > 0) {
        return 'w-1/12 bg-emerald-500';
    }

    return 'w-0 bg-emerald-500';
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-6">
        <div
            v-if="!props.hasActiveTenant || !props.metrics"
            class="rounded-2xl border border-dashed border-border bg-card p-8 text-center shadow-xs"
        >
            <div class="mx-auto flex max-w-md flex-col items-center gap-3">
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-primary/10 text-primary"
                >
                    <Building2 class="size-6" />
                </div>
                <h1 class="text-xl font-bold text-foreground">
                    Bem-vindo ao Backoffice Multi-Tenant
                </h1>
                <p class="text-sm text-muted-foreground">
                    Ainda não possui nenhuma organização ativa associada à sua
                    sessão. Crie o seu primeiro tenant para ativar o onboarding,
                    quotas e gestão de subscrição.
                </p>
                <div v-if="props.canCreateTenant" class="pt-2">
                    <Button as-child class="gap-2">
                        <Link :href="route('tenants.index')">
                            <Plus class="size-4" />
                            <span>Criar primeiro tenant</span>
                        </Link>
                    </Button>
                </div>
            </div>
        </div>

        <template v-else>
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <div class="flex items-center gap-2.5">
                        <div
                            v-if="props.metrics.tenant.logo_path"
                            class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-card"
                        >
                            <img
                                :src="props.metrics.tenant.logo_path"
                                :alt="props.metrics.tenant.name"
                                class="size-full object-contain p-0.5"
                            />
                        </div>
                        <Building2 v-else class="size-5 text-primary" />
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ props.metrics.tenant.name }}
                        </h1>
                        <span
                            v-if="props.metrics.tenant.role_label"
                            class="rounded-md bg-muted px-2 py-0.5 text-xs font-semibold text-muted-foreground"
                        >
                            {{ props.metrics.tenant.role_label }}
                        </span>
                    </div>
                    <p class="font-mono text-xs text-muted-foreground">
                        Identificador ativo: {{ props.metrics.tenant.slug }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="gap-1.5 text-xs"
                    >
                        <Link :href="route('tenant.members.index')">
                            <Users class="size-3.5" />
                            <span>Equipa</span>
                        </Link>
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="gap-1.5 text-xs"
                    >
                        <Link :href="route('tenant.settings.edit')">
                            <Settings class="size-3.5" />
                            <span>Preferências</span>
                        </Link>
                    </Button>
                    <Button as-child size="sm" class="gap-1.5 text-xs">
                        <Link :href="route('subscription.billing.index')">
                            <CreditCard class="size-3.5" />
                            <span>Planos e Faturação</span>
                        </Link>
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div
                    class="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-semibold text-muted-foreground"
                                >Subscrição Atual</span
                            >
                            <CreditCard class="size-4 text-primary" />
                        </div>
                        <div class="flex items-baseline justify-between gap-2">
                            <h2 class="text-lg font-bold text-card-foreground">
                                {{
                                    props.metrics.subscription?.plan_name ??
                                    'Sem subscrição'
                                }}
                            </h2>
                            <span
                                v-if="props.metrics.subscription"
                                class="rounded-full bg-primary/10 px-2.5 py-0.5 text-[11px] font-semibold text-primary"
                            >
                                {{ props.metrics.subscription.status_label }}
                            </span>
                        </div>
                        <p
                            v-if="props.metrics.subscription?.on_trial"
                            class="text-xs text-amber-600 dark:text-amber-400"
                        >
                            {{
                                props.metrics.subscription.trial_days_remaining
                            }}
                            dias restantes de período experimental.
                        </p>
                        <p
                            v-else-if="props.metrics.subscription?.is_canceled"
                            class="text-xs text-destructive"
                        >
                            Cancelada — acesso garantido até
                            {{ props.metrics.subscription.ends_at ?? '—' }}.
                        </p>
                        <p
                            v-else-if="
                                props.metrics.subscription
                                    ?.has_pending_downgrade
                            "
                            class="text-xs text-amber-600 dark:text-amber-400"
                        >
                            Downgrade agendado para
                            {{ props.metrics.subscription.pending_plan_name }}.
                        </p>
                        <p
                            v-else-if="props.metrics.subscription"
                            class="text-xs text-muted-foreground"
                        >
                            Próxima renovação:
                            {{
                                props.metrics.subscription
                                    .current_period_ends_at ?? '—'
                            }}
                        </p>
                    </div>

                    <div class="mt-4 border-t border-border/60 pt-3">
                        <Link
                            :href="route('subscription.billing.index')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                        >
                            <span>Gerir subscrição</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>
                </div>

                <div
                    class="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-semibold text-muted-foreground"
                                >Armazenamento do Tenant</span
                            >
                            <HardDrive class="size-4 text-primary" />
                        </div>
                        <div class="flex items-baseline justify-between">
                            <span
                                class="text-lg font-bold text-card-foreground"
                            >
                                {{ props.metrics.usage.storage_used_mb }} MB
                            </span>
                            <span class="text-xs text-muted-foreground">
                                de {{ props.metrics.usage.max_storage_mb }} MB
                                ({{ storagePercentage }}%)
                            </span>
                        </div>
                        <div
                            class="h-2 w-full overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full transition-all duration-500 ease-out"
                                :class="storageBarClass"
                            />
                        </div>
                    </div>

                    <div
                        class="mt-4 border-t border-border/60 pt-3 text-xs text-muted-foreground"
                    >
                        Quota definida pelo plano ativo.
                    </div>
                </div>

                <div
                    class="flex flex-col justify-between rounded-xl border border-border bg-card p-5 shadow-xs"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-semibold text-muted-foreground"
                                >Configuração Inicial</span
                            >
                            <ListChecks class="size-4 text-primary" />
                        </div>
                        <div class="flex items-baseline justify-between">
                            <h2 class="text-lg font-bold text-card-foreground">
                                {{
                                    props.metrics.onboarding
                                        .progress_percentage
                                }}% concluído
                            </h2>
                            <span class="text-xs text-muted-foreground">
                                {{
                                    props.metrics.onboarding.completed_items
                                }}/{{ props.metrics.onboarding.total_items }}
                                etapas
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{
                                props.metrics.onboarding.is_completed
                                    ? 'Organização configurada na totalidade.'
                                    : 'Existem tarefas recomendadas por concluir.'
                            }}
                        </p>
                    </div>

                    <div class="mt-4 border-t border-border/60 pt-3">
                        <Link
                            :href="route('onboarding.wizard.show')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                        >
                            <span>{{
                                props.metrics.onboarding.is_completed
                                    ? 'Rever checklist'
                                    : 'Continuar onboarding'
                            }}</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>
                </div>
            </div>

            <PlanUsageMeter
                :current-users="props.metrics.usage.current_users"
                :max-users="props.metrics.usage.max_users"
                :is-unlimited="props.metrics.usage.is_unlimited_users"
            />

            <div class="grid gap-6 lg:grid-cols-2">
                <div
                    class="rounded-xl border border-border bg-card p-6 shadow-xs"
                >
                    <div
                        class="mb-4 flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <div class="flex items-center gap-2">
                            <Sparkles class="size-4 text-primary" />
                            <h2 class="text-sm font-bold text-card-foreground">
                                Funcionalidades Premium do Plano
                            </h2>
                        </div>
                        <Link
                            :href="route('subscription.billing.index')"
                            class="text-xs font-semibold text-primary hover:underline"
                        >
                            Comparar planos
                        </Link>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="feature in props.metrics.features"
                            :key="feature.key"
                            class="flex items-center justify-between rounded-lg border p-3 text-xs"
                            :class="{
                                'border-emerald-500/30 bg-emerald-500/5':
                                    feature.enabled,
                                'border-border/60 bg-muted/30 opacity-75':
                                    !feature.enabled,
                            }"
                        >
                            <div class="flex items-center gap-2.5">
                                <CheckCircle2
                                    v-if="feature.enabled"
                                    class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                />
                                <Lock
                                    v-else
                                    class="size-4 shrink-0 text-muted-foreground"
                                />
                                <div>
                                    <p class="font-semibold text-foreground">
                                        {{ feature.label }}
                                    </p>
                                    <p
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ feature.description }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="ml-2 shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                :class="{
                                    'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400':
                                        feature.enabled,
                                    'bg-muted text-muted-foreground':
                                        !feature.enabled,
                                }"
                            >
                                {{ feature.enabled ? 'Ativa' : 'Bloqueada' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-border bg-card p-6 shadow-xs"
                >
                    <div
                        class="mb-4 flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <div class="flex items-center gap-2">
                            <History class="size-4 text-primary" />
                            <h2 class="text-sm font-bold text-card-foreground">
                                Registos Recentes de Faturação
                            </h2>
                        </div>
                        <Link
                            v-if="props.metrics.tenant.is_owner"
                            :href="route('subscription.audit-logs.index')"
                            class="text-xs font-semibold text-primary hover:underline"
                        >
                            Ver histórico completo
                        </Link>
                    </div>

                    <div
                        v-if="!props.metrics.tenant.is_owner"
                        class="py-8 text-center text-xs text-muted-foreground"
                    >
                        O histórico detalhado de faturação está disponível
                        apenas para o proprietário do tenant.
                    </div>

                    <div
                        v-else-if="props.metrics.recent_audit_logs.length === 0"
                        class="py-8 text-center text-xs text-muted-foreground"
                    >
                        Sem alterações de subscrição registadas até ao momento.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="log in props.metrics.recent_audit_logs"
                            :key="log.id"
                            class="flex items-center justify-between rounded-lg border border-border/70 p-3 text-xs"
                        >
                            <div class="space-y-1">
                                <span class="font-semibold text-foreground">
                                    {{ log.action_label }}
                                </span>
                                <p
                                    v-if="
                                        log.from_plan_name && log.to_plan_name
                                    "
                                    class="text-[11px] text-muted-foreground"
                                >
                                    {{ log.from_plan_name }} &rarr;
                                    {{ log.to_plan_name }}
                                </p>
                                <p
                                    v-else-if="log.to_plan_name"
                                    class="text-[11px] text-muted-foreground"
                                >
                                    {{ log.to_plan_name }}
                                </p>
                            </div>

                            <div class="text-right">
                                <span class="font-bold text-foreground">{{
                                    log.prorated_amount
                                }}</span>
                                <div
                                    class="flex items-center justify-end gap-1 font-mono text-[10px] text-muted-foreground"
                                >
                                    <Clock class="size-3" />
                                    <span>{{ log.created_at_formatted }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
