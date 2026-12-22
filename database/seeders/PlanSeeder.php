<?php

namespace Database\Seeders;

use App\Enums\PlanFeature;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Plano Inicial',
                'slug' => 'inicial',
                'description' => 'Plano base essencial para pequenas equipas e primeiros passos.',
                'price_cents' => 0,
                'currency' => 'EUR',
                'billing_period' => 'monthly',
                'is_active' => true,
                'sort_order' => 10,
                'max_users' => 3,
                'max_storage_mb' => 1024,
                'trial_days' => 14,
                'features' => [],
            ],
            [
                'name' => 'Plano Profissional',
                'slug' => 'profissional',
                'description' => 'Plano ideal para empresas em crescimento com funcionalidades avançadas.',
                'price_cents' => 2900,
                'currency' => 'EUR',
                'billing_period' => 'monthly',
                'is_active' => true,
                'sort_order' => 20,
                'max_users' => 15,
                'max_storage_mb' => 5120,
                'trial_days' => 14,
                'features' => [
                    PlanFeature::AdvancedBranding->value,
                    PlanFeature::ExportReports->value,
                ],
            ],
            [
                'name' => 'Plano Empresarial',
                'slug' => 'empresarial',
                'description' => 'Solução completa sem limites com acesso à API, auditoria e suporte prioritário.',
                'price_cents' => 7900,
                'currency' => 'EUR',
                'billing_period' => 'monthly',
                'is_active' => true,
                'sort_order' => 30,
                'max_users' => null,
                'max_storage_mb' => 20480,
                'trial_days' => 14,
                'features' => PlanFeature::values(),
            ],
        ];

        foreach ($plans as $planData) {
            Plan::query()->updateOrCreate(
                ['slug' => $planData['slug']],
                $planData,
            );
        }
    }
}
