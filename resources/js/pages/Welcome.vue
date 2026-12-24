<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    CreditCard,
    ShieldCheck,
    Wand2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

const highlights = [
    {
        icon: ShieldCheck,
        title: 'Isolamento Multi-Tenant Rigoroso',
        description:
            'Crie múltiplas organizações numa única conta, com slugs únicos, permissões por tenant, sessão dinâmica e API protegida por X-Tenant.',
    },
    {
        icon: Wand2,
        title: 'Onboarding Self-Service Instantâneo',
        description:
            'Aprovisionamento automático no registo, wizard passo a passo para branding e equipa, e checklist de primeira configuração.',
    },
    {
        icon: CreditCard,
        title: 'Planos, Quotas e Billing Pró-Rata',
        description:
            'Período experimental de 14 dias, upgrades imediatos com cálculo pró-rata, downgrades agendados ou imediatos e auditoria imutável.',
    },
];
</script>

<template>
    <Head title="Plataforma Multi-Tenant" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="border-b border-border/70 bg-card/80 backdrop-blur">
            <div
                class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 md:px-6"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <Building2 class="size-5" />
                    </div>
                    <span class="text-sm font-bold tracking-tight sm:text-base">
                        Portal Multi-Tenant
                    </span>
                </div>

                <nav class="flex items-center gap-2">
                    <Button
                        v-if="$page.props.auth.user"
                        as-child
                        size="sm"
                        class="gap-1.5"
                    >
                        <Link :href="dashboard()">
                            <span>Aceder ao Dashboard</span>
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <template v-else>
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="login()">Entrar</Link>
                        </Button>
                        <Button as-child size="sm" class="gap-1.5">
                            <Link :href="register()">
                                <span>Criar conta</span>
                                <ArrowRight class="size-3.5" />
                            </Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>

        <main
            class="flex flex-1 flex-col items-center justify-center px-4 py-16 md:px-6"
        >
            <div class="mx-auto max-w-3xl space-y-6 text-center">
                <span
                    class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                >
                    Gestão de Organizações, Onboarding e Subscrições
                </span>

                <h1 class="text-3xl font-extrabold tracking-tight sm:text-5xl">
                    Gira múltiplos tenants com isolamento total e controlo de
                    planos
                </h1>

                <p
                    class="mx-auto max-w-2xl text-sm text-muted-foreground sm:text-base"
                >
                    Uma plataforma unificada para criar organizações, alternar
                    de contexto sem novo login, concluir a configuração inicial
                    e acompanhar limites, quotas e faturação em tempo real.
                </p>

                <div
                    class="flex flex-wrap items-center justify-center gap-3 pt-2"
                >
                    <Button
                        v-if="$page.props.auth.user"
                        as-child
                        size="lg"
                        class="gap-2"
                    >
                        <Link :href="dashboard()">
                            <span>Abrir Dashboard</span>
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <template v-else>
                        <Button as-child size="lg" class="gap-2">
                            <Link :href="register()">
                                <span>Começar gratuitamente</span>
                                <ArrowRight class="size-4" />
                            </Link>
                        </Button>
                        <Button as-child variant="outline" size="lg">
                            <Link :href="login()">Já tenho conta</Link>
                        </Button>
                    </template>
                </div>
            </div>

            <div class="mx-auto mt-16 grid max-w-6xl gap-6 md:grid-cols-3">
                <div
                    v-for="item in highlights"
                    :key="item.title"
                    class="rounded-2xl border border-border bg-card p-6 text-left shadow-xs"
                >
                    <div
                        class="mb-4 flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <component :is="item.icon" class="size-5" />
                    </div>
                    <h2 class="text-base font-bold text-card-foreground">
                        {{ item.title }}
                    </h2>
                    <p
                        class="mt-2 text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ item.description }}
                    </p>
                </div>
            </div>
        </main>

        <footer
            class="border-t border-border/70 py-6 text-center text-xs text-muted-foreground"
        >
            Portal Multi-Tenant &bull; Gestão de Organizações e Subscrições
        </footer>
    </div>
</template>
