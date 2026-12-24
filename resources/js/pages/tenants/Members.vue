<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Building2,
    Lock,
    Plus,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import PlanUsageMeter from '@/components/subscriptions/PlanUsageMeter.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { QuotaData, TenantMemberItem } from '@/types';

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
                title: 'Membros e Quotas',
                href: '/tenant/members',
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
    members: TenantMemberItem[];
    quota: QuotaData;
}>();

const showAddCard = ref(false);

const form = useForm({
    name: '',
    email: '',
    role: 'member',
    permissions: [] as string[],
});

function submitMember(): void {
    form.post(route('tenant.members.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showAddCard.value = false;
        },
    });
}
</script>

<template>
    <Head :title="`Membros e Quotas - ${props.tenant.name}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-3">
                <Button as-child variant="outline" size="icon" class="size-9">
                    <Link :href="route('tenants.index')">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <div class="flex items-center gap-2">
                        <Building2 class="size-5 text-muted-foreground" />
                        <h1
                            class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >
                            Membros: {{ props.tenant.name }}
                        </h1>
                    </div>
                    <p class="font-mono text-xs text-muted-foreground">
                        Gestão de colaboradores com controlo de limites do
                        plano.
                    </p>
                </div>
            </div>

            <div v-if="props.quota.can_add_user">
                <Button
                    v-if="!showAddCard"
                    class="gap-1.5"
                    @click="showAddCard = true"
                >
                    <Plus class="size-4" />
                    <span>Adicionar membro</span>
                </Button>
            </div>
            <div
                v-else
                class="flex items-center gap-1.5 rounded-lg border border-destructive/30 bg-destructive/10 px-3 py-1.5 text-xs font-semibold text-destructive"
            >
                <Lock class="size-3.5" />
                <span>Limite do plano atingido</span>
            </div>
        </div>

        <PlanUsageMeter
            :current-users="props.quota.current_users"
            :max-users="props.quota.max_users"
            :is-unlimited="props.quota.is_unlimited"
        />

        <div
            v-if="showAddCard"
            class="rounded-xl border border-border bg-card p-6 shadow-xs"
        >
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-card-foreground">
                        Adicionar Novo Membro
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        O membro será vinculado exclusivamente a este tenant.
                    </p>
                </div>
                <Button variant="ghost" size="sm" @click="showAddCard = false">
                    Cancelar
                </Button>
            </div>

            <form @submit.prevent="submitMember" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="member_name">Nome</Label>
                        <Input
                            id="member_name"
                            v-model="form.name"
                            type="text"
                            placeholder="Nome completo"
                            required
                        />
                        <p
                            v-if="form.errors.name"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="member_email">Email</Label>
                        <Input
                            id="member_email"
                            v-model="form.email"
                            type="email"
                            placeholder="colaborador@empresa.pt"
                            required
                        />
                        <p
                            v-if="form.errors.email"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="role">Função</Label>
                    <select
                        id="role"
                        v-model="form.role"
                        class="flex h-9 w-full rounded-md border border-input bg-neutral-900 px-3 py-1 text-sm text-neutral-100 shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <option
                            value="member"
                            class="bg-neutral-900 text-neutral-100"
                        >
                            Membro
                        </option>
                        <option
                            value="admin"
                            class="bg-neutral-900 text-neutral-100"
                        >
                            Administrador
                        </option>
                        <option
                            value="viewer"
                            class="bg-neutral-900 text-neutral-100"
                        >
                            Visualizador
                        </option>
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="showAddCard = false"
                    >
                        Cancelar
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Adicionar
                    </Button>
                </div>
            </form>
        </div>

        <div
            class="overflow-hidden rounded-xl border border-border bg-card shadow-xs"
        >
            <div class="border-b border-border/60 p-4">
                <div class="flex items-center gap-2">
                    <Users class="size-4 text-primary" />
                    <h2 class="text-sm font-semibold text-card-foreground">
                        Membros Ativos ({{ props.members.length }})
                    </h2>
                </div>
            </div>

            <div class="divide-y divide-border/60">
                <div
                    v-for="member in props.members"
                    :key="member.id"
                    class="flex items-center justify-between p-4 text-xs transition-colors hover:bg-accent/30"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted font-bold text-foreground"
                        >
                            {{
                                member.name
                                    ? member.name.charAt(0).toUpperCase()
                                    : 'U'
                            }}
                        </span>
                        <div>
                            <div
                                class="flex items-center gap-2 font-semibold text-foreground"
                            >
                                <span>{{ member.name }}</span>
                                <span
                                    v-if="member.is_owner"
                                    class="inline-flex items-center gap-0.5 rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400"
                                >
                                    <ShieldCheck class="size-3" />
                                    Proprietário
                                </span>
                            </div>
                            <span class="text-muted-foreground">{{
                                member.email
                            }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <span
                            class="rounded-md bg-muted px-2 py-1 font-semibold text-muted-foreground"
                        >
                            {{ member.role_label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
