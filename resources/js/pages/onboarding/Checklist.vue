<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Building2, Sparkles, Wand2 } from '@lucide/vue';
import OnboardingChecklistCard from '@/components/onboarding/OnboardingChecklistCard.vue';
import OnboardingProgressBar from '@/components/onboarding/OnboardingProgressBar.vue';
import { Button } from '@/components/ui/button';
import type { ChecklistItem, OnboardingData } from '@/types';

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
                title: 'Checklist',
                href: '/onboarding/checklist',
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
}>();
</script>

<template>
    <Head :title="`Checklist de Configuração - ${props.tenant.name}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <Button as-child variant="outline" size="icon" class="size-9">
                    <Link :href="route('onboarding.wizard.show')">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <div class="flex items-center gap-2">
                        <Building2 class="size-5 text-muted-foreground" />
                        <h1
                            class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >
                            Checklist: {{ props.tenant.name }}
                        </h1>
                    </div>
                    <p class="font-mono text-xs text-muted-foreground">
                        Acompanhe o estado das tarefas de ativação da
                        organização.
                    </p>
                </div>
            </div>

            <Button as-child variant="outline" size="sm" class="gap-1.5">
                <Link :href="route('onboarding.wizard.show')">
                    <Wand2 class="size-3.5 text-primary" />
                    <span>Abrir Wizard</span>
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

        <OnboardingChecklistCard :items="props.checklist" />

        <div
            class="flex items-center justify-between border-t border-border/60 pt-2 text-xs text-muted-foreground"
        >
            <span class="inline-flex items-center gap-1.5">
                <Sparkles class="size-3.5 text-primary" />
                As tarefas são concluídas automaticamente à medida que executa
                as ações no sistema.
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
