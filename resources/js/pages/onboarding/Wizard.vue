<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    LayoutDashboard,
    Sparkles,
} from '@lucide/vue';
import OnboardingBrandingStep from '@/components/onboarding/OnboardingBrandingStep.vue';
import OnboardingChecklistCard from '@/components/onboarding/OnboardingChecklistCard.vue';
import OnboardingProgressBar from '@/components/onboarding/OnboardingProgressBar.vue';
import OnboardingTeamStep from '@/components/onboarding/OnboardingTeamStep.vue';
import { Button } from '@/components/ui/button';
import type { BrandingData, ChecklistItem, OnboardingData } from '@/types';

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
                title: 'Onboarding',
                href: '/onboarding',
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
    onboarding: OnboardingData;
    checklist: ChecklistItem[];
    branding: BrandingData;
}>();
</script>

<template>
    <Head :title="`Configuração Inicial — ${props.tenant.name}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <div class="flex items-center gap-2">
                    <Building2 class="size-5 text-muted-foreground" />
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Configuração de {{ props.tenant.name }}
                    </h1>
                </div>
                <p class="text-xs text-muted-foreground">
                    Complete os passos recomendados para aprovisionar totalmente
                    os recursos da organização.
                </p>
            </div>

            <Button
                as-child
                variant="outline"
                size="sm"
                class="gap-1.5 self-start sm:self-auto"
            >
                <Link :href="route('dashboard')">
                    <LayoutDashboard class="size-4" />
                    <span>Ir para o Dashboard</span>
                </Link>
            </Button>
        </div>

        <OnboardingProgressBar
            :progress-percentage="props.onboarding.progress_percentage"
            :current-step="props.onboarding.current_step"
            :is-completed="props.onboarding.is_completed"
            :total-items="props.onboarding.total_items"
            :completed-items="props.onboarding.completed_items"
        />

        <div
            v-if="props.onboarding.is_completed"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-6 shadow-xs"
        >
            <div class="flex items-start gap-4">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white"
                >
                    <CheckCircle2 class="size-6" />
                </span>
                <div class="space-y-1">
                    <h2
                        class="text-lg font-bold text-emerald-950 dark:text-emerald-100"
                    >
                        Parabéns! A sua organização está totalmente configurada.
                    </h2>
                    <p class="text-xs text-emerald-800 dark:text-emerald-300">
                        Todas as etapas do onboarding inicial e da checklist
                        foram concluídas com sucesso. Já pode operar em pleno
                        isolamento.
                    </p>
                    <div class="pt-3">
                        <Button
                            as-child
                            class="gap-2 bg-emerald-600 text-white hover:bg-emerald-700"
                        >
                            <Link :href="route('dashboard')">
                                <span>Aceder ao Painel Principal</span>
                                <ArrowRight class="size-4" />
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <OnboardingBrandingStep
            v-if="props.onboarding.current_step === 'branding'"
            :tenant-name="props.tenant.name"
            :branding="props.branding"
        />

        <OnboardingTeamStep
            v-else-if="props.onboarding.current_step === 'team'"
            :tenant-name="props.tenant.name"
        />

        <div v-else class="space-y-6">
            <OnboardingChecklistCard :items="props.checklist" />
        </div>

        <div
            class="flex items-center justify-between border-t border-border/60 pt-2 text-xs text-muted-foreground"
        >
            <span class="inline-flex items-center gap-1.5">
                <Sparkles class="size-3.5 text-primary" />
                Setup instantâneo com isolamento por tenant.
            </span>
            <Link
                :href="route('onboarding.checklist.index')"
                class="underline underline-offset-4 hover:text-foreground"
            >
                Ver apenas checklist detalhada
            </Link>
        </div>
    </div>
</template>
