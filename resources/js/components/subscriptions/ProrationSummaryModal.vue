<script setup lang="ts">
import { ArrowUpRight, CheckCircle2, CreditCard, Sparkles } from '@lucide/vue';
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
        processing?: boolean;
    }>(),
    {
        processing: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm', planId: number): void;
}>();

function onConfirm(): void {
    if (props.plan) {
        emit('confirm', props.plan.id);
    }
}
</script>

<template>
    <Dialog :open="props.open" @update:open="(val) => emit('update:open', val)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <div
                        class="flex size-8 items-center justify-center rounded-full bg-primary/10 text-primary"
                    >
                        <ArrowUpRight class="size-4" />
                    </div>
                    <DialogTitle>Confirmação de Upgrade</DialogTitle>
                </div>
                <DialogDescription class="text-xs">
                    Resumo do cálculo financeiro apurado pelo backend para a
                    transição de plano.
                </DialogDescription>
            </DialogHeader>

            <div v-if="props.plan" class="space-y-4 py-2">
                <div
                    class="space-y-3 rounded-xl border border-border/80 bg-muted/40 p-4"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-2.5 text-xs text-muted-foreground"
                    >
                        <span>Novo Plano Contratado</span>
                        <strong class="font-bold text-foreground">{{
                            props.plan.name
                        }}</strong>
                    </div>

                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-2.5 text-xs text-muted-foreground"
                    >
                        <span>Preço Mensal Regular</span>
                        <span class="font-medium text-foreground"
                            >{{ props.plan.formatted_price }}/mês</span
                        >
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <div>
                            <span class="text-xs font-bold text-foreground"
                                >Cobrança Pró-Rata Imediata</span
                            >
                            <p class="text-[11px] text-muted-foreground">
                                Proporcional aos dias restantes do ciclo
                            </p>
                        </div>
                        <span class="text-base font-extrabold text-primary">
                            {{
                                props.plan.formatted_prorated_amount ??
                                props.plan.formatted_price
                            }}
                        </span>
                    </div>
                </div>

                <div
                    class="space-y-1.5 rounded-lg border border-primary/20 bg-primary/5 p-3 text-xs"
                >
                    <div
                        class="flex items-center gap-1.5 font-semibold text-primary"
                    >
                        <Sparkles class="size-3.5" />
                        <span>Ativação Imediata</span>
                    </div>
                    <p class="leading-relaxed text-muted-foreground">
                        Ao confirmar, o novo limite de utilizadores e as
                        funcionalidades premium ficarão imediatamente
                        disponíveis para todos os membros da sua organização.
                    </p>
                </div>
            </div>

            <DialogFooter class="flex flex-row justify-end gap-2 pt-2">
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
                    size="sm"
                    class="gap-1.5"
                    :disabled="props.processing"
                    @click="onConfirm"
                >
                    <CreditCard class="size-3.5" />
                    <span>Confirmar Upgrade</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
