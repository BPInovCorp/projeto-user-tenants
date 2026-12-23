<?php

namespace Database\Factories;

use App\Enums\SubscriptionAuditAction;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionAuditLog>
 */
class SubscriptionAuditLogFactory extends Factory
{
    protected $model = SubscriptionAuditLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'subscription_id' => Subscription::factory(),
            'user_id' => User::factory(),
            'action' => SubscriptionAuditAction::Upgraded,
            'from_plan_id' => Plan::factory(),
            'to_plan_id' => Plan::factory(),
            'prorated_amount_cents' => 1500,
            'currency' => 'EUR',
            'description' => 'Upgrade imediato com cobrança proporcional pró-rata.',
            'metadata' => [
                'note' => 'Operação de teste',
            ],
            'created_at' => now(),
        ];
    }

    public function trialStarted(): static
    {
        return $this->state(static fn (): array => [
            'action' => SubscriptionAuditAction::TrialStarted,
            'from_plan_id' => null,
            'prorated_amount_cents' => 0,
            'description' => 'Subscrição experimental iniciada.',
        ]);
    }

    public function downgradeScheduled(): static
    {
        return $this->state(static fn (): array => [
            'action' => SubscriptionAuditAction::DowngradeScheduled,
            'prorated_amount_cents' => 0,
            'description' => 'Downgrade agendado para o final do ciclo de faturação corrente.',
        ]);
    }

    public function canceled(): static
    {
        return $this->state(static fn (): array => [
            'action' => SubscriptionAuditAction::Canceled,
            'to_plan_id' => null,
            'prorated_amount_cents' => 0,
            'description' => 'Cancelamento de subscrição registado. Acesso mantido até ao termo do ciclo contratado.',
        ]);
    }
}
