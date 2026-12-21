<script setup lang="ts">
import { computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Shield, SkipForward, UserPlus } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

declare function route(
    name: string,
    params?: Record<string, unknown> | (string | number)[],
): string;

defineProps<{
    tenantName: string;
}>();

const form = useForm({
    name: '',
    email: '',
    role: 'member',
    permissions: [] as string[],
});

const availableRoles = [
    {
        value: 'admin',
        label: 'Administrador',
        description:
            'Acesso total de gestão operacional da organização, exceto eliminação do tenant.',
        allowedPermissions: [
            { value: 'tenant.view', label: 'Visualizar tenant' },
            { value: 'tenant.update', label: 'Atualizar dados' },
            { value: 'settings.view', label: 'Ver configurações' },
            { value: 'settings.update', label: 'Gerir configurações' },
            { value: 'members.view', label: 'Ver membros' },
            { value: 'members.manage', label: 'Gerir equipa' },
        ],
    },
    {
        value: 'member',
        label: 'Membro',
        description:
            'Colaborador com acesso às operações normais e consulta de configurações.',
        allowedPermissions: [
            { value: 'tenant.view', label: 'Visualizar tenant' },
            { value: 'settings.view', label: 'Ver configurações' },
            { value: 'members.view', label: 'Ver membros' },
        ],
    },
    {
        value: 'viewer',
        label: 'Visualizador',
        description:
            'Acesso em modo de apenas leitura aos dados da organização.',
        allowedPermissions: [
            { value: 'tenant.view', label: 'Visualizar tenant' },
            { value: 'settings.view', label: 'Ver configurações' },
        ],
    },
];

const currentRoleConfig = computed(() => {
    return (
        availableRoles.find((r) => r.value === form.role) ?? availableRoles[1]
    );
});

function onRoleChange(): void {
    const allowed = currentRoleConfig.value.allowedPermissions.map(
        (p) => p.value,
    );
    form.permissions = form.permissions.filter((p) => allowed.includes(p));
}

function submitInvite(): void {
    form.post(route('onboarding.member.invite'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
}

function skipStep(): void {
    router.post(
        route('onboarding.team.skip'),
        {},
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
        <div
            class="mb-6 flex items-start justify-between border-b border-border/60 pb-4"
        >
            <div>
                <div class="flex items-center gap-2">
                    <UserPlus class="size-5 text-primary" />
                    <h2 class="text-lg font-bold text-card-foreground">
                        Passo 2: Convite da Equipa e Permissões
                    </h2>
                </div>
                <p class="mt-1 text-xs text-muted-foreground">
                    Adicione o primeiro colaborador à organização
                    <strong class="text-foreground">{{ tenantName }}</strong>
                    com limites de acesso estritos.
                </p>
            </div>
            <span
                class="rounded-md bg-muted px-2 py-1 text-xs font-semibold text-muted-foreground"
            >
                Etapa 2 de 3
            </span>
        </div>

        <form @submit.prevent="submitInvite" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="member_name">Nome do colaborador</Label>
                    <Input
                        id="member_name"
                        v-model="form.name"
                        type="text"
                        placeholder="Ex.: Marta Ferreira"
                        required
                    />
                    <p v-if="form.errors.name" class="text-xs text-destructive">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <Label for="member_email">Endereço de email</Label>
                    <Input
                        id="member_email"
                        v-model="form.email"
                        type="email"
                        placeholder="marta@empresa.pt"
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

            <div class="space-y-3">
                <Label class="text-xs font-medium text-muted-foreground">
                    Função na Organização
                </Label>
                <div class="grid gap-3 sm:grid-cols-3">
                    <button
                        v-for="role in availableRoles"
                        :key="role.value"
                        type="button"
                        class="flex flex-col items-start gap-1 rounded-xl border p-3.5 text-left transition-all hover:border-primary/60"
                        :class="{
                            'border-primary bg-primary/5 ring-1 ring-primary/30':
                                form.role === role.value,
                            'border-border bg-card': form.role !== role.value,
                        }"
                        @click="
                            form.role = role.value;
                            onRoleChange();
                        "
                    >
                        <div
                            class="flex items-center gap-1.5 text-sm font-semibold text-foreground"
                        >
                            <Shield class="size-4 text-primary" />
                            <span>{{ role.label }}</span>
                        </div>
                        <p
                            class="text-[11px] leading-relaxed text-muted-foreground"
                        >
                            {{ role.description }}
                        </p>
                    </button>
                </div>
                <p v-if="form.errors.role" class="text-xs text-destructive">
                    {{ form.errors.role }}
                </p>
            </div>

            <div
                class="space-y-3 rounded-lg border border-border/80 bg-muted/30 p-4"
            >
                <div class="flex items-center justify-between">
                    <Label class="text-xs font-semibold text-foreground">
                        Permissões Granulares Permitidas (Função:
                        {{ currentRoleConfig.label }})
                    </Label>
                    <span class="text-[11px] text-muted-foreground">
                        Não ultrapassa os limites da função
                    </span>
                </div>

                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="perm in currentRoleConfig.allowedPermissions"
                        :key="perm.value"
                        class="flex cursor-pointer items-center gap-2 rounded-md border border-border/50 bg-card p-2 text-xs hover:bg-accent/40"
                    >
                        <input
                            v-model="form.permissions"
                            type="checkbox"
                            :value="perm.value"
                            class="size-4 rounded border-input text-primary focus:ring-primary"
                        />
                        <span class="font-medium text-foreground">{{
                            perm.label
                        }}</span>
                    </label>
                </div>
                <p
                    v-if="form.errors.permissions"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.permissions }}
                </p>
            </div>

            <div
                class="flex items-center justify-between border-t border-border/60 pt-4"
            >
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="gap-1.5 text-muted-foreground hover:text-foreground"
                    @click="skipStep"
                >
                    <SkipForward class="size-3.5" />
                    <span>Ignorar este passo por agora</span>
                </Button>

                <Button
                    type="submit"
                    class="inline-flex items-center gap-2"
                    :disabled="form.processing"
                >
                    <span>Convidar e concluir etapa</span>
                    <ArrowRight class="size-4" />
                </Button>
            </div>
        </form>
    </div>
</template>
