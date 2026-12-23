<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Clock,
    CreditCard,
    FileText,
    History,
    Shield,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { AuditLogItem } from '@/types';

declare function route(
    name: string,
    params?: Record<string, unknown> | (string | number)[],
): string;

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: '/dashboard',
            },
            {
                title: 'Faturação',
                href: '/billing',
            },
            {
                title: 'Histórico de Auditoria',
                href: '/billing/audit-logs',
            },
        ],
    },
});

const props = defineProps<{
    tenant: {
        id: number;
        name: string;
        slug: string;
    };
    logs: AuditLogItem[];
}>();

function actionBadgeClass(action: string): string {
    switch (action) {
        case 'upgraded':
            return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30';
        case 'downgrade_scheduled':
        case 'downgrade_applied':
            return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/30';
        case 'canceled':
            return 'bg-destructive/10 text-destructive border-destructive/30';
        default:
            return 'bg-muted text-muted-foreground border-border';
    }
}
</script>

<template>
    <Head :title="`Auditoria de Subscrição — ${props.tenant.name}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <Button as-child variant="outline" size="icon" class="size-9">
                    <Link :href="route('subscription.billing.index')">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <div class="flex items-center gap-2">
                        <History class="size-5 text-primary" />
                        <h1
                            class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >
                            Auditoria de Subscrição: {{ props.tenant.name }}
                        </h1>
                    </div>
                    <p class="font-mono text-xs text-muted-foreground">
                        Registo imutável de transições de plano, ajustes
                        pró-rata e cancelamentos.
                    </p>
                </div>
            </div>

            <Button
                as-child
                variant="outline"
                size="sm"
                class="gap-1.5 text-xs"
            >
                <Link :href="route('subscription.billing.index')">
                    <CreditCard class="size-3.5" />
                    <span>Voltar à Faturação</span>
                </Link>
            </Button>
        </div>

        <div
            class="overflow-hidden rounded-xl border border-border bg-card shadow-xs"
        >
            <div
                class="flex items-center justify-between border-b border-border/60 p-4"
            >
                <div class="flex items-center gap-2">
                    <FileText class="size-4 text-primary" />
                    <h2 class="text-sm font-semibold text-card-foreground">
                        Histórico Cronológico de Alterações ({{
                            props.logs.length
                        }})
                    </h2>
                </div>
                <span class="text-[11px] font-medium text-muted-foreground">
                    Ordenado da mais recente para a mais antiga
                </span>
            </div>

            <div
                v-if="props.logs.length === 0"
                class="p-8 text-center text-xs text-muted-foreground"
            >
                Não existem registos de auditoria de subscrição para este
                tenant.
            </div>

            <div v-else class="divide-y divide-border/60">
                <div
                    v-for="log in props.logs"
                    :key="log.id"
                    class="flex flex-col gap-3 p-4 text-xs transition-colors hover:bg-accent/30 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                                :class="actionBadgeClass(log.action)"
                            >
                                {{ log.action_label }}
                            </span>

                            <span
                                v-if="log.from_plan_name && log.to_plan_name"
                                class="font-medium text-foreground"
                            >
                                {{ log.from_plan_name }} &rarr;
                                <strong>{{ log.to_plan_name }}</strong>
                            </span>
                            <span
                                v-else-if="log.to_plan_name"
                                class="font-medium text-foreground"
                            >
                                <strong>{{ log.to_plan_name }}</strong>
                            </span>
                        </div>

                        <p
                            v-if="log.description"
                            class="text-[11px] text-muted-foreground"
                        >
                            {{ log.description }}
                        </p>
                    </div>

                    <div
                        class="flex items-center gap-4 self-end sm:self-center"
                    >
                        <div class="text-right">
                            <span class="font-bold text-foreground">
                                {{ log.prorated_amount }}
                            </span>
                            <div
                                class="flex items-center justify-end gap-1 text-[10px] text-muted-foreground"
                            >
                                <Shield class="size-3 text-muted-foreground" />
                                <span>{{ log.user_name }}</span>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-1 font-mono text-[11px] text-muted-foreground"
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
