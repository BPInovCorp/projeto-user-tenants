<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\CancelSubscriptionAction;
use App\Actions\Subscriptions\ScheduleDowngradeAction;
use App\Actions\Subscriptions\UpgradeSubscriptionAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Enums\SubscriptionAuditAction;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SubscriptionTransitionTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected UpgradeSubscriptionAction $upgradeAction;

    protected ScheduleDowngradeAction $downgradeAction;

    protected CancelSubscriptionAction $cancelAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->upgradeAction = app(UpgradeSubscriptionAction::class);
        $this->downgradeAction = app(ScheduleDowngradeAction::class);
        $this->cancelAction = app(CancelSubscriptionAction::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_upgrade_applies_immediately_and_creates_audit_log(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Upgrade');

        $this->tenantContext->set($tenant);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();

        $subscription = $this->upgradeAction->execute($tenant, $enterprisePlan, $owner);

        $this->assertSame($enterprisePlan->id, $subscription->plan_id);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertNull($subscription->trial_ends_at);
        $this->assertNull($subscription->pending_plan_id);

        $this->assertDatabaseHas('subscription_audit_logs', [
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'action' => SubscriptionAuditAction::Upgraded->value,
            'to_plan_id' => $enterprisePlan->id,
        ]);
    }

    public function test_upgrade_to_same_plan_is_blocked(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Mesmo Plano');

        $this->tenantContext->set($tenant);

        $proPlan = Plan::query()->where('slug', 'profissional')->firstOrFail();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('O tenant já se encontra no plano selecionado.');

        $this->upgradeAction->execute($tenant, $proPlan, $owner);
    }

    public function test_schedule_downgrade_preserves_current_plan_and_records_pending(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Downgrade');

        $this->tenantContext->set($tenant);

        $inicialPlan = Plan::query()->where('slug', 'inicial')->firstOrFail();
        $proPlan = Plan::query()->where('slug', 'profissional')->firstOrFail();

        $subscription = $this->downgradeAction->execute($tenant, $inicialPlan, $owner);

        $this->assertSame($proPlan->id, $subscription->plan_id);
        $this->assertSame($inicialPlan->id, $subscription->pending_plan_id);
        $this->assertTrue($subscription->hasPendingDowngrade());

        $this->assertDatabaseHas('subscription_audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => SubscriptionAuditAction::DowngradeScheduled->value,
            'from_plan_id' => $proPlan->id,
            'to_plan_id' => $inicialPlan->id,
            'prorated_amount_cents' => 0,
        ]);
    }

    public function test_cancellation_during_trial_terminates_access_immediately(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Cancel Trial');

        $this->tenantContext->set($tenant);

        $subscription = $this->cancelAction->execute($tenant, $owner);

        $this->assertSame(SubscriptionStatus::Canceled, $subscription->status);
        $this->assertTrue($subscription->isCanceled());
        $this->assertFalse($subscription->active());

        $this->assertDatabaseHas('subscription_audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => SubscriptionAuditAction::Canceled->value,
        ]);
    }

    public function test_cancellation_during_paid_cycle_retains_access_until_period_end(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Cancel Pago');

        $this->tenantContext->set($tenant);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();
        $subscription = $this->upgradeAction->execute($tenant, $enterprisePlan, $owner);

        $cycleEnd = $subscription->current_period_ends_at;
        $this->assertNotNull($cycleEnd);

        $canceledSubscription = $this->cancelAction->execute($tenant, $owner);

        $this->assertSame(SubscriptionStatus::Canceled, $canceledSubscription->status);
        $this->assertSame($cycleEnd->toDateTimeString(), $canceledSubscription->ends_at?->toDateTimeString());
        $this->assertTrue($canceledSubscription->active());

        $this->travelTo($cycleEnd->copy()->addHour());

        $this->assertFalse($canceledSubscription->fresh()?->active());
    }
}
