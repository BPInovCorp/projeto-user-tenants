<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Building2,
    Check,
    ChevronsUpDown,
    Layers,
    Plus,
    Settings,
} from '@lucide/vue';
import { route } from '@/lib/route';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { AccessibleTenant, SharedData } from '@/types';

const page = usePage<SharedData>();

const activeTenant = computed(() => page.props.tenantContext?.active ?? null);
const accessibleTenants = computed<AccessibleTenant[]>(
    () => page.props.tenantContext?.accessible ?? [],
);
const canCreateTenant = computed(() =>
    Boolean(page.props.tenantContext?.can_create),
);

function switchTenant(tenantId: number): void {
    if (activeTenant.value?.id === tenantId) {
        return;
    }

    router.post(
        route('tenants.switch', { tenant: tenantId }),
        {},
        {
            preserveState: false,
            preserveScroll: true,
        },
    );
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
    <DropdownMenu>
        <DropdownMenuTrigger :as-child="true">
            <Button
                variant="outline"
                class="flex h-9 max-w-[200px] items-center justify-between gap-2 border-border/80 bg-background px-3 text-left font-normal sm:max-w-[240px]"
            >
                <div class="flex items-center gap-2 truncate">
                    <span
                        v-if="activeTenant"
                        class="flex size-2 shrink-0 rounded-full bg-emerald-500"
                    />
                    <span
                        v-else
                        class="flex size-2 shrink-0 rounded-full bg-amber-500"
                    />
                    <img
                        v-if="activeTenant?.setting?.logo_path"
                        :src="activeTenant.setting.logo_path"
                        :alt="activeTenant.name"
                        class="size-4 shrink-0 rounded-sm object-contain"
                    />
                    <span
                        v-else-if="activeTenant"
                        class="flex size-4 shrink-0 items-center justify-center rounded-sm bg-white text-[9px] leading-none font-bold text-neutral-950"
                    >
                        {{ tenantInitials(activeTenant.name) }}
                    </span>
                    <Building2
                        v-else
                        class="size-4 shrink-0 text-muted-foreground"
                    />
                    <span class="truncate text-xs font-semibold sm:text-sm">
                        {{
                            activeTenant
                                ? activeTenant.name
                                : 'Selecionar tenant'
                        }}
                    </span>
                </div>
                <ChevronsUpDown
                    class="size-3.5 shrink-0 text-muted-foreground opacity-70"
                />
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="start" class="w-64">
            <DropdownMenuLabel class="text-xs text-muted-foreground">
                Tenants disponíveis
            </DropdownMenuLabel>

            <DropdownMenuGroup class="max-h-56 overflow-y-auto">
                <DropdownMenuItem
                    v-for="tenant in accessibleTenants"
                    :key="tenant.id"
                    class="flex cursor-pointer items-center justify-between py-2 text-xs"
                    @click="switchTenant(tenant.id)"
                >
                    <div class="flex items-center gap-2 truncate">
                        <img
                            v-if="tenant.logo_path"
                            :src="tenant.logo_path"
                            :alt="tenant.name"
                            class="size-4 shrink-0 rounded-sm object-contain"
                        />
                        <span
                            v-else
                            class="flex size-4 shrink-0 items-center justify-center rounded-sm bg-white text-[9px] leading-none font-bold text-neutral-950"
                        >
                            {{ tenantInitials(tenant.name) }}
                        </span>
                        <span
                            class="truncate"
                            :class="{
                                'font-semibold text-foreground':
                                    tenant.is_current,
                                'text-muted-foreground': !tenant.is_current,
                            }"
                        >
                            {{ tenant.name }}
                        </span>
                    </div>
                    <Check
                        v-if="tenant.is_current"
                        class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                    />
                </DropdownMenuItem>

                <div
                    v-if="accessibleTenants.length === 0"
                    class="px-2 py-3 text-center text-xs text-muted-foreground"
                >
                    Sem tenants associados.
                </div>
            </DropdownMenuGroup>

            <DropdownMenuSeparator />

            <DropdownMenuItem as-child>
                <Link
                    :href="route('tenants.index')"
                    class="flex cursor-pointer items-center gap-2 py-1.5 text-xs font-medium text-foreground"
                >
                    <Layers class="size-3.5 text-muted-foreground" />
                    <span>Gerir todos os tenants</span>
                </Link>
            </DropdownMenuItem>

            <DropdownMenuItem v-if="activeTenant" as-child>
                <Link
                    :href="route('tenant.settings.edit')"
                    class="flex cursor-pointer items-center gap-2 py-1.5 text-xs font-medium text-foreground"
                >
                    <Settings class="size-3.5 text-muted-foreground" />
                    <span>Configurações do tenant ativo</span>
                </Link>
            </DropdownMenuItem>

            <DropdownMenuItem v-if="canCreateTenant" as-child>
                <Link
                    :href="route('tenants.index')"
                    class="flex cursor-pointer items-center gap-2 py-1.5 text-xs font-semibold text-primary"
                >
                    <Plus class="size-3.5" />
                    <span>Criar novo tenant</span>
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
