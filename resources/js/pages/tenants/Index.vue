<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    Globe,
    Plus,
    Settings,
    ShieldCheck,
    Trash2,
} from '@lucide/vue';
import DeleteTenantModal from '@/components/tenants/DeleteTenantModal.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TenantListItem } from '@/types';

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
        ],
    },
});

const props = defineProps<{
    tenants: TenantListItem[];
    canCreate: boolean;
}>();

const showCreateCard = ref(false);
const selectedDeleteTenant = ref<TenantListItem | null>(null);
const isDeleteModalOpen = ref(false);

const deleteForm = useForm({});

const form = useForm({
    name: '',
    slug: '',
    timezone: 'Europe/Lisbon',
    locale: 'pt_PT',
    date_format: 'd/m/Y',
    theme: 'system',
    notifications_enabled: true as boolean,
});

function submitCreate(): void {
    form.post(route('tenants.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreateCard.value = false;
        },
    });
}

function switchTenant(tenantId: number): void {
    router.post(
        route('tenants.switch', { tenant: tenantId }),
        {},
        {
            preserveState: false,
            preserveScroll: true,
        },
    );
}

function openDeleteModal(tenant: TenantListItem): void {
    selectedDeleteTenant.value = tenant;
    isDeleteModalOpen.value = true;
}

function confirmDelete(tenantId: number): void {
    deleteForm.delete(route('tenants.destroy', { tenant: tenantId }), {
        preserveState: false,
        preserveScroll: true,
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            selectedDeleteTenant.value = null;
        },
    });
}

function tenantInitials(name: string): string {
    const words = name
        .trim()
        .split(/\s+/)
        .filter((word) => word.length > 0);

    if (words.length === 0) {
        return 'TN';
    }

    if (words.length === 1) {
        return words[0].slice(0, 2).toUpperCase();
    }

    return `${words[0][0]}${words[words.length - 1][0]}`.toUpperCase();
}
</script>

<template>
    <Head title="Gestão de Tenants" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Tenants e Organizações
                </h1>
                <p class="text-sm text-muted-foreground">
                    Alterne entre tenants ou crie novas organizações com
                    isolamento total de dados e configurações independentes.
                </p>
            </div>

            <Button
                v-if="props.canCreate && !showCreateCard"
                class="inline-flex items-center gap-2"
                @click="showCreateCard = true"
            >
                <Plus class="size-4" />
                <span>Criar novo tenant</span>
            </Button>
        </div>

        <div
            v-if="showCreateCard"
            class="rounded-xl border border-border bg-card p-6 shadow-xs"
        >
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-card-foreground">
                        Novo Tenant
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Preencha a identificação própria e preferências iniciais
                        para esta organização.
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="sm"
                    @click="showCreateCard = false"
                >
                    Cancelar
                </Button>
            </div>

            <form @submit.prevent="submitCreate" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="name">Nome da organização</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="Ex.: Inovcorp Portugal"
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
                        <Label for="slug"
                            >Identificador / Slug (opcional)</Label
                        >
                        <Input
                            id="slug"
                            v-model="form.slug"
                            type="text"
                            placeholder="Ex.: inovcorp-pt"
                        />
                        <p
                            v-if="form.errors.slug"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.slug }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5">
                        <Label for="timezone">Fuso horário</Label>
                        <Input
                            id="timezone"
                            v-model="form.timezone"
                            type="text"
                        />
                        <p
                            v-if="form.errors.timezone"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.timezone }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="locale">Idioma predefinido</Label>
                        <select
                            id="locale"
                            v-model="form.locale"
                            class="flex h-9 w-full rounded-md border border-input bg-neutral-900 px-3 py-1 text-sm text-neutral-100 shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none dark:bg-neutral-900 dark:text-neutral-100"
                        >
                            <option
                                value="pt_PT"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Português (pt_PT)
                            </option>
                            <option
                                value="en"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Inglês (en)
                            </option>
                            <option
                                value="es"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Espanhol (es)
                            </option>
                            <option
                                value="fr"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                Francês (fr)
                            </option>
                        </select>
                        <p
                            v-if="form.errors.locale"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.locale }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="date_format">Formato de data</Label>
                        <select
                            id="date_format"
                            v-model="form.date_format"
                            class="flex h-9 w-full rounded-md border border-input bg-neutral-900 px-3 py-1 text-sm text-neutral-100 shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none dark:bg-neutral-900 dark:text-neutral-100"
                        >
                            <option
                                value="d/m/Y"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                DD/MM/AAAA (d/m/Y)
                            </option>
                            <option
                                value="Y-m-d"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                AAAA-MM-DD (Y-m-d)
                            </option>
                            <option
                                value="m/d/Y"
                                class="bg-neutral-900 text-neutral-100"
                            >
                                MM/DD/AAAA (m/d/Y)
                            </option>
                        </select>
                        <p
                            v-if="form.errors.date_format"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.date_format }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="showCreateCard = false"
                    >
                        Cancelar
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Criar e ativar tenant
                    </Button>
                </div>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="tenant in props.tenants"
                :key="tenant.id"
                class="flex flex-col justify-between rounded-xl border p-5 shadow-xs transition-all"
                :class="{
                    'border-primary/60 bg-primary/5 ring-1 ring-primary/30':
                        tenant.is_current,
                    'border-border bg-card hover:border-border/80':
                        !tenant.is_current,
                }"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div
                                v-if="tenant.setting?.logo_path"
                                class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-card"
                            >
                                <img
                                    :src="tenant.setting.logo_path"
                                    :alt="tenant.name"
                                    class="size-full object-contain p-0.5"
                                />
                            </div>
                            <div
                                v-else
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-border/50 bg-white text-xs font-bold text-neutral-950"
                            >
                                {{ tenantInitials(tenant.name) }}
                            </div>
                            <div>
                                <h3 class="font-semibold text-card-foreground">
                                    {{ tenant.name }}
                                </h3>
                                <p
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ tenant.slug }}
                                </p>
                            </div>
                        </div>

                        <span
                            v-if="tenant.is_current"
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                        >
                            <CheckCircle2 class="size-3.5" />
                            Ativo
                        </span>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-2 pt-2 text-xs text-muted-foreground"
                    >
                        <span
                            v-if="tenant.role_label"
                            class="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 font-medium text-muted-foreground"
                        >
                            <ShieldCheck
                                v-if="tenant.is_owner"
                                class="size-3 text-emerald-500"
                            />
                            {{ tenant.role_label }}
                        </span>

                        <span
                            v-if="tenant.setting"
                            class="inline-flex items-center gap-1 rounded-md bg-muted/60 px-2 py-0.5"
                        >
                            <Globe class="size-3" />
                            {{ tenant.setting.locale }} &bull;
                            {{ tenant.setting.timezone }}
                        </span>
                    </div>
                </div>

                <div
                    class="mt-6 flex items-center justify-between border-t border-border/60 pt-4"
                >
                    <Button
                        v-if="!tenant.is_current"
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        @click="switchTenant(tenant.id)"
                    >
                        <span>Mudar para este tenant</span>
                        <ArrowRight class="size-3.5" />
                    </Button>
                    <span
                        v-else
                        class="text-xs font-medium text-muted-foreground"
                    >
                        Contexto atual da sessão
                    </span>

                    <div class="flex items-center gap-2">
                        <Link
                            v-if="tenant.is_current"
                            :href="route('tenant.settings.edit')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                        >
                            <Settings class="size-3.5" />
                            <span>Configurações</span>
                        </Link>

                        <Button
                            v-if="tenant.is_owner"
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                            @click="openDeleteModal(tenant)"
                        >
                            <Trash2 class="size-3.5" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <DeleteTenantModal
            v-model:open="isDeleteModalOpen"
            :tenant="selectedDeleteTenant"
            :processing="deleteForm.processing"
            @confirm="confirmDelete"
        />
    </div>
</template>
