<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CreditCard, FileText, Sparkles } from '@lucide/vue';
import PlanCard from '@/components/subscriptions/PlanCard.vue';
import ProrationSummaryModal from '@/components/subscriptions/ProrationSummaryModal.vue';
import SubscriptionCycleInfo from '@/components/subscriptions/SubscriptionCycleInfo.vue';
import { Button } from '@/components/ui/button';
import type { BillingPlanItem, SubscriptionCycleInfoData } from '@/types';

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
                title: 'Tenants',
                href: '/tenants',
            },
            {
                title: 'Faturação e Planos',
                href: '/billing',
            },
        ],
    },
});

const props = defineProps<{
    tenant: {
        id: number;
        name: string;
        slug: string;
        is_owner: boolean;
    };
    plans: BillingPlanItem[];
    cycle: SubscriptionCycleInfoData | null;
}>();

const selectedUpgradePlan = ref<BillingPlanItem | null>(null);
const isUpgradeModalOpen = ref(false);

const upgradeForm = useForm({
    plan_id: 0,
});

function openUpgradeModal(plan: BillingPlanItem): void {
    selectedUpgradePlan.value = plan;
    isUpgradeModalOpen.value = true;
}

function confirmUpgrade(planId: number): void {
    upgradeForm.plan_id = planId;
    upgradeForm.post(route('subscription.billing.upgrade'), {
        preserveScroll: true,
        onSuccess: () => {
            isUpgradeModalOpen.value = false;
            selectedUpgradePlan.value = null;
        },
    });
}

function handleDowngrade(plan: BillingPlanItem): void {
    if (
        !confirm(
            `Confirma o agendamento de downgrade para o ${plan.name}? A alteração entrará em vigor no final do ciclo de faturação corrente.`,
        )
    ) {
        return;
    }

    router.post(
        route('subscription.billing.downgrade'),
        { plan_id: plan.id },
        {
            preserveScroll: true,
        },
    );
}

function handleCancelSubscription(): void {
    if (
        !confirm(
            'Tem a certeza de que pretende cancelar a sua subscrição? O acesso será garantido até ao final do ciclo contratado.',
        )
    ) {
        return;
    }

    router.post(
        route('subscription.billing.cancel'),
        {},
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <Head :title="`Faturação e Planos — ${props.tenant.name}`" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-3">
                <Button as-child variant="outline" size="icon" class="size-9">
                    <Link :href="route('tenants.index')">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <div class="flex items-center gap-2">
                        <CreditCard class="size-5 text-primary" />
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground"
                        >
                            Planos e Faturação: {{ props.tenant.name }}
                        </h1>
                    </div>
                    <p class="font-mono text-xs text-muted-foreground">
                        Gestão transparente de subscrições, transições de plano
                        e auditoria financeira.
                    </p>
                </div>
            </div>

            <Button
                v-if="props.tenant.is_owner"
                as-child
                variant="outline"
                size="sm"
                class="gap-1.5 self-start text-xs sm:self-auto"
            >
                <Link :href="route('subscription.audit-logs.index')">
                    <FileText class="size-3.5 text-muted-foreground" />
                    <span>Histórico de Auditoria</span>
                </Link>
            </Button>
        </div>

        <SubscriptionCycleInfo
            :cycle="props.cycle"
            :is-owner="props.tenant.is_owner"
            @cancel="handleCancelSubscription"
        />

        <div class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-foreground">
                    Catálogo de Planos
                </h2>
                <p class="text-xs text-muted-foreground">
                    Escolha o plano mais adequado à dimensão e necessidades
                    operacionais da sua organização.
                </p>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <PlanCard
                    v-for="plan in props.plans"
                    :key="plan.id"
                    :plan="plan"
                    :is-owner="props.tenant.is_owner"
                    @upgrade="openUpgradeModal"
                    @downgrade="handleDowngrade"
                />
            </div>
        </div>

        <ProrationSummaryModal
            v-model:open="isUpgradeModalOpen"
            :plan="selectedUpgradePlan"
            :processing="upgradeForm.processing"
            @confirm="confirmUpgrade"
        />

        <div
            class="flex items-center justify-between border-t border-border/60 pt-4 text-xs text-muted-foreground"
        >
            <span class="inline-flex items-center gap-1.5">
                <Sparkles class="size-3.5 text-primary" />
                Cálculos pró-rata rigorosos e proteção total de dados por
                tenant.
            </span>
            <Link
                :href="route('tenants.index')"
                class="underline underline-offset-4 hover:text-foreground"
            >
                Voltar à gestão de tenants
            </Link>
        </div>
    </div>
</template>
