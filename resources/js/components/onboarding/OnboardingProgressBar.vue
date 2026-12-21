<script setup lang="ts">
import { computed } from 'vue';
import { Check, CheckCircle2, Sparkles } from '@lucide/vue';
import type { OnboardingStep } from '@/types';

const props = withDefaults(
    defineProps<{
        progressPercentage: number;
        currentStep: OnboardingStep | string;
        isCompleted: boolean;
        totalItems?: number;
        completedItems?: number;
    }>(),
    {
        totalItems: 5,
        completedItems: 0,
    },
);

const steps = [
    { key: 'branding', number: 1, label: 'Identidade e Branding' },
    { key: 'team', number: 2, label: 'Equipa e Acessos' },
    { key: 'checklist', number: 3, label: 'Checklist de Arranque' },
];

const widthClass = computed(() => {
    if (props.isCompleted || props.progressPercentage >= 100) {
        return 'w-full';
    }
    if (props.progressPercentage >= 80) {
        return 'w-4/5';
    }
    if (props.progressPercentage >= 60) {
        return 'w-3/5';
    }
    if (props.progressPercentage >= 40) {
        return 'w-2/5';
    }
    if (props.progressPercentage >= 20) {
        return 'w-1/5';
    }

    return 'w-0';
});
</script>

<template>
    <div class="rounded-xl border border-border bg-card p-4 shadow-xs md:p-5">
        <div
            class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2">
                <Sparkles class="size-4 text-primary" />
                <span class="text-sm font-semibold text-card-foreground">
                    Progresso de Configuração Inicial
                </span>
                <span
                    class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary"
                >
                    {{ props.progressPercentage }}%
                </span>
            </div>

            <div
                class="flex items-center gap-2 text-xs font-medium text-muted-foreground"
            >
                <span
                    v-if="props.isCompleted"
                    class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400"
                >
                    <CheckCircle2 class="size-3.5" />
                    Onboarding concluído com sucesso
                </span>
                <span v-else>
                    {{ props.completedItems }} de {{ props.totalItems }} tarefas
                    concluídas
                </span>
            </div>
        </div>

        <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
            <div
                class="h-full rounded-full bg-primary transition-all duration-500 ease-out"
                :class="widthClass"
            />
        </div>

        <div
            class="mt-4 hidden grid-cols-3 gap-2 border-t border-border/60 pt-4 sm:grid"
        >
            <div
                v-for="step in steps"
                :key="step.key"
                class="flex items-center gap-2 text-xs"
            >
                <span
                    class="flex size-5 shrink-0 items-center justify-center rounded-full font-bold"
                    :class="{
                        'bg-emerald-500 text-white': props.isCompleted,
                        'bg-primary text-primary-foreground':
                            !props.isCompleted &&
                            props.currentStep === step.key,
                        'bg-muted text-muted-foreground':
                            !props.isCompleted &&
                            props.currentStep !== step.key,
                    }"
                >
                    <Check v-if="props.isCompleted" class="size-3" />
                    <span v-else>{{ step.number }}</span>
                </span>
                <span
                    class="truncate font-medium"
                    :class="{
                        'font-semibold text-foreground':
                            props.currentStep === step.key,
                        'text-muted-foreground': props.currentStep !== step.key,
                    }"
                >
                    {{ step.label }}
                </span>
            </div>
        </div>
    </div>
</template>
