<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\StartTrialSubscriptionAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Enums\PlanFeature;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanSubscriptionSetupTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected StartTrialSubscriptionAction $startTrialAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->startTrialAction = app(StartTrialSubscriptionAction::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_plan_seeder_creates_three_default_plans_with_correct_limits(): void
    {
        $this->assertSame(3, Plan::query()->count());

        $inicial = Plan::query()->where('slug', 'inicial')->firstOrFail();
        $this->assertSame(3, $inicial->max_users);
        $this->assertSame(0, $inicial->price_cents);
        $this->assertFalse($inicial->hasFeature(PlanFeature::AdvancedBranding));

        $profissional = Plan::query()->where('slug', 'profissional')->firstOrFail();
        $this->assertSame(15, $profissional->max_users);
        $this->assertSame(2900, $profissional->price_cents);
        $this->assertTrue($profissional->hasFeature(PlanFeature::AdvancedBranding));

        $empresarial = Plan::query()->where('slug', 'empresarial')->firstOrFail();
        $this->assertNull($empresarial->max_users);
        $this->assertTrue($empresarial->hasUnlimitedUsers());
        $this->assertTrue($empresarial->hasFeature(PlanFeature::ApiAccess));
        $this->assertTrue($empresarial->hasFeature(PlanFeature::AuditLogs));
    }

    public function test_tenant_creation_automatically_provisions_trial_subscription_for_professional_plan(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Nova');

        $this->tenantContext->set($tenant);

        $subscription = $tenant->subscription;
        $this->assertInstanceOf(Subscription::class, $subscription);
        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status);
        $this->assertSame('profissional', $subscription->plan?->slug);
        $this->assertTrue($subscription->onTrial());
        $this->assertNotNull($subscription->trial_ends_at);
        $this->assertSame(14, $subscription->trialDaysRemaining());
    }

    public function test_start_trial_action_is_idempotent_and_prevents_duplicate_active_subscriptions(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Idempotente');

        $this->tenantContext->set($tenant);

        $firstSub = $this->startTrialAction->execute($tenant);
        $secondSub = $this->startTrialAction->execute($tenant);

        $this->assertSame($firstSub->id, $secondSub->id);
        $this->assertSame(1, Subscription::query()->where('tenant_id', $tenant->id)->count());
    }

    public function test_subscriptions_respect_tenant_isolation(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $this->tenantContext->set($tenantA);

        $subsA = Subscription::query()->get();
        $this->assertCount(1, $subsA);
        $this->assertSame($tenantA->id, $subsA->first()?->tenant_id);

        $subB = Subscription::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->firstOrFail();

        $this->assertNull(Subscription::query()->find($subB->id));
    }
}
