<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Circle, ExternalLink, ListChecks } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { ChecklistItem } from '@/types';

declare function route(
    name: string,
    params?: Record<string, unknown> | (string | number)[],
): string;

const props = defineProps<{
    items: ChecklistItem[];
}>();

function markCompleted(key: string): void {
    router.post(
        route('onboarding.checklist.complete'),
        { key },
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
        <div
            class="mb-5 flex items-center justify-between border-b border-border/60 pb-4"
        >
            <div class="flex items-center gap-2">
                <ListChecks class="size-5 text-primary" />
                <div>
                    <h2 class="text-lg font-bold text-card-foreground">
                        Checklist de Primeira Configuração
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Tarefas essenciais recomendadas para colocar a sua
                        organização em pleno funcionamento.
                    </p>
                </div>
            </div>
        </div>

        <div class="space-y-3">
            <div
                v-for="item in props.items"
                :key="item.id"
                class="flex flex-col justify-between gap-3 rounded-lg border p-4 transition-all sm:flex-row sm:items-center"
                :class="{
                    'border-emerald-500/30 bg-emerald-500/5': item.is_completed,
                    'border-border/80 bg-background hover:border-border':
                        !item.is_completed,
                }"
            >
                <div class="flex items-start gap-3">
                    <button
                        type="button"
                        class="mt-0.5 shrink-0 cursor-pointer"
                        :disabled="item.is_completed"
                        @click="markCompleted(item.key)"
                    >
                        <CheckCircle2
                            v-if="item.is_completed"
                            class="size-5 text-emerald-600 dark:text-emerald-400"
                        />
                        <Circle
                            v-else
                            class="size-5 text-muted-foreground transition-colors hover:text-primary"
                        />
                    </button>

                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <h3
                                class="text-sm font-semibold"
                                :class="{
                                    'text-foreground line-through opacity-70':
                                        item.is_completed,
                                    'text-foreground': !item.is_completed,
                                }"
                            >
                                {{ item.title }}
                            </h3>
                            <span
                                v-if="item.is_completed"
                                class="py-0.2 rounded-full bg-emerald-500/10 px-2 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400"
                            >
                                Concluído
                            </span>
                        </div>
                        <p
                            v-if="item.description"
                            class="text-xs text-muted-foreground"
                        >
                            {{ item.description }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end sm:self-center">
                    <Button
                        v-if="!item.is_completed && item.action_url"
                        as-child
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs"
                    >
                        <Link :href="item.action_url">
                            <span>Configurar</span>
                            <ExternalLink
                                class="size-3 text-muted-foreground"
                            />
                        </Link>
                    </Button>

                    <Button
                        v-if="!item.is_completed"
                        variant="ghost"
                        size="sm"
                        class="h-8 text-xs text-muted-foreground hover:text-foreground"
                        @click="markCompleted(item.key)"
                    >
                        Marcar como feita
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
