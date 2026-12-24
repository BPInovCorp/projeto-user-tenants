<script setup lang="ts">
import { ArrowDownRight, Calendar, Clock, Zap } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { BillingPlanItem } from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        plan: BillingPlanItem | null;
        effectiveDate?: string | null;
        processing?: boolean;
    }>(),
    {
        effectiveDate: null,
        processing: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm-scheduled', planId: number): void;
    (e: 'confirm-immediate', planId: number): void;
}>();

function formatDate(isoString: string | null): string {
    if (!isoString) {
        return 'final do ciclo atual';
    }

    return new Date(isoString).toLocaleDateString('pt-PT', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

function onConfirmScheduled(): void {
    if (props.plan) {
        emit('confirm-scheduled', props.plan.id);
    }
}

function onConfirmImmediate(): void {
    if (props.plan) {
        emit('confirm-immediate', props.plan.id);
    }
}
</script>

<template>
    <Dialog :open="props.open" @update:open="(val) => emit('update:open', val)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <div
                        class="flex size-8 items-center justify-center rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400"
                    >
                        <ArrowDownRight class="size-4" />
                    </div>
                    <DialogTitle>Alteração para Plano Inferior</DialogTitle>
                </div>
                <DialogDescription class="text-xs">
                    Escolha se pretende agendar o downgrade para o fim do ciclo
                    ou aplicá-lo de imediato.
                </DialogDescription>
            </DialogHeader>

            <div v-if="props.plan" class="space-y-4 py-2">
                <div
                    class="space-y-3 rounded-xl border border-border/80 bg-muted/40 p-4"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-2.5 text-xs text-muted-foreground"
                    >
                        <span>Plano Pretendido</span>
                        <strong class="font-bold text-foreground">{{
                            props.plan.name
                        }}</strong>
                    </div>

                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-2.5 text-xs text-muted-foreground"
                    >
                        <span>Novo Valor Mensal</span>
                        <span class="font-semibold text-foreground"
                            >{{ props.plan.formatted_price }}/mês</span
                        >
                    </div>

                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-2.5 text-xs"
                    >
                        <span class="text-muted-foreground"
                            >Data do Ciclo Seguinte</span
                        >
                        <span
                            class="inline-flex items-center gap-1 font-semibold text-amber-600 dark:text-amber-400"
                        >
                            <Calendar class="size-3.5" />
                            {{ formatDate(props.effectiveDate) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-muted-foreground"
                            >Ajuste Pró-Rata se Aplicado Agora</span
                        >
                        <span class="font-bold text-foreground">
                            {{
                                props.plan.formatted_prorated_amount ?? '0,00 €'
                            }}
                        </span>
                    </div>
                </div>

                <div
                    class="space-y-1.5 rounded-lg border border-amber-500/30 bg-amber-500/5 p-3 text-xs"
                >
                    <div
                        class="flex items-center gap-1.5 font-semibold text-amber-600 dark:text-amber-400"
                    >
                        <Clock class="size-3.5" />
                        <span>Opções de Aplicação</span>
                    </div>
                    <p class="leading-relaxed text-muted-foreground">
                        <strong>Agendar:</strong> mantém o plano atual até
                        {{ formatDate(props.effectiveDate) }}.
                        <br />
                        <strong>Aplicar Agora:</strong> ativa de imediato os
                        novos limites e funcionalidades com ajuste proporcional.
                    </p>
                    <p
                        v-if="
                            props.plan.can_apply_immediate_downgrade === false
                        "
                        class="pt-1 font-medium text-destructive"
                    >
                        A aplicação imediata está bloqueada porque o número
                        atual de membros ativos excede o limite deste plano.
                    </p>
                </div>
            </div>

            <DialogFooter
                class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end"
            >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="props.processing"
                    @click="emit('update:open', false)"
                >
                    Cancelar
                </Button>
                <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    class="gap-1.5"
                    :disabled="
                        props.processing ||
                        props.plan?.can_apply_immediate_downgrade === false
                    "
                    @click="onConfirmImmediate"
                >
                    <Zap class="size-3.5" />
                    <span>Aplicar Agora</span>
                </Button>
                <Button
                    type="button"
                    size="sm"
                    class="gap-1.5"
                    :disabled="props.processing"
                    @click="onConfirmScheduled"
                >
                    <Clock class="size-3.5" />
                    <span>Agendar Fim do Ciclo</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
