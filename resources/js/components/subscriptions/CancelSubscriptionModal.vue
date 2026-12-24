<script setup lang="ts">
import { AlertTriangle, XCircle } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        open: boolean;
        onTrial: boolean;
        cycleEndDate?: string | null;
        processing?: boolean;
    }>(),
    {
        cycleEndDate: null,
        processing: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm'): void;
}>();

function formatDate(isoString: string | null): string {
    if (!isoString) {
        return 'final do ciclo contratado';
    }

    return new Date(isoString).toLocaleDateString('pt-PT', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}
</script>

<template>
    <Dialog :open="props.open" @update:open="(val) => emit('update:open', val)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <div
                        class="flex size-8 items-center justify-center rounded-full bg-destructive/10 text-destructive"
                    >
                        <AlertTriangle class="size-4" />
                    </div>
                    <DialogTitle>Cancelar Subscrição</DialogTitle>
                </div>
                <DialogDescription class="text-xs">
                    Confirmação definitiva de término da subscrição da
                    organização.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 py-2">
                <div
                    class="space-y-2 rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-xs"
                >
                    <p class="font-bold text-destructive">
                        Atenção: Esta ação não é reversível.
                    </p>
                    <p class="leading-relaxed text-foreground">
                        Após cancelar, não poderá agendar alterações, upgrades
                        ou downgrades nesta subscrição.
                    </p>
                </div>

                <div
                    class="rounded-lg border border-border/80 bg-muted/40 p-3 text-xs leading-relaxed text-muted-foreground"
                >
                    <span v-if="props.onTrial">
                        Por se encontrar em período experimental (Free Trial), o
                        cancelamento terá efeito imediato e o acesso às
                        funcionalidades do plano será encerrado de seguida.
                    </span>
                    <span v-else>
                        Por se encontrar num ciclo pago, manterá o acesso
                        integral às funcionalidades contratadas até
                        {{ formatDate(props.cycleEndDate) }}, sem qualquer
                        renovação automática posterior.
                    </span>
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
                    Manter Subscrição
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    size="sm"
                    class="gap-1.5"
                    :disabled="props.processing"
                    @click="emit('confirm')"
                >
                    <XCircle class="size-3.5" />
                    <span>Confirmar Cancelamento</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
