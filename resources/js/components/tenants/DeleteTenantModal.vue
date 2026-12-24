<script setup lang="ts">
import { AlertTriangle, Trash2 } from '@lucide/vue';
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
        tenant: {
            id: number;
            name: string;
            slug: string;
        } | null;
        processing?: boolean;
    }>(),
    {
        processing: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm', tenantId: number): void;
}>();

function onConfirm(): void {
    if (props.tenant) {
        emit('confirm', props.tenant.id);
    }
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
                    <DialogTitle>Eliminar Tenant</DialogTitle>
                </div>
                <DialogDescription class="text-xs">
                    Confirmação exclusiva do proprietário para desativação e
                    remoção lógica da organização.
                </DialogDescription>
            </DialogHeader>

            <div v-if="props.tenant" class="space-y-4 py-2">
                <div
                    class="space-y-2 rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-xs"
                >
                    <p class="font-semibold text-foreground">
                        Está prestes a eliminar o tenant
                        <strong>{{ props.tenant.name }}</strong> (<span
                            class="font-mono"
                            >{{ props.tenant.slug }}</span
                        >).
                    </p>
                    <p class="leading-relaxed text-muted-foreground">
                        Todos os acessos ao backoffice e à API para esta
                        organização serão revogados imediatamente. Os registos
                        financeiros de auditoria permanecem preservados em
                        arquivo.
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
                    variant="destructive"
                    size="sm"
                    class="gap-1.5"
                    :disabled="props.processing"
                    @click="onConfirm"
                >
                    <Trash2 class="size-3.5" />
                    <span>Eliminar Tenant</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
