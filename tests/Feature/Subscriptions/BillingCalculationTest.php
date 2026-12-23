<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Subscriptions\BillingCalculatorService;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected BillingCalculatorService $calculator;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = app(BillingCalculatorService::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_prorated_upgrade_calculates_exact_difference_mid_cycle(): void
    {
        $cycleStart = CarbonImmutable::parse('2026-05-01 00:00:00');
        $cycleEnd = CarbonImmutable::parse('2026-06-01 00:00:00');
        $upgradeDate = CarbonImmutable::parse('2026-05-16 12:00:00');

        $this->travelTo($cycleStart);

        $tenant = Tenant::factory()->create();
        $this->tenantContext->set($tenant);

        $planA = Plan::factory()->create(['price_cents' => 2000]);
        $planB = Plan::factory()->create(['price_cents' => 5000]);

        $subscription = Subscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $planA->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => $cycleStart,
            'current_period_starts_at' => $cycleStart,
            'current_period_ends_at' => $cycleEnd,
            'trial_ends_at' => null,
        ]);

        $proration = $this->calculator->calculateUpgradeProration($subscription, $planB, $upgradeDate);

        $this->assertSame(1500, $proration);
    }

    public function test_trial_upgrade_charges_proportional_new_plan_without_unused_credit(): void
    {
        $cycleStart = CarbonImmutable::parse('2026-05-01 00:00:00');
        $cycleEnd = CarbonImmutable::parse('2026-06-01 00:00:00');
        $midDate = CarbonImmutable::parse('2026-05-16 12:00:00');

        $this->travelTo($cycleStart);

        $tenant = Tenant::factory()->create();
        $this->tenantContext->set($tenant);

        $proPlan = Plan::query()->where('slug', 'profissional')->firstOrFail();
        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();

        $subscription = Subscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $proPlan->id,
            'status' => SubscriptionStatus::Trialing,
            'starts_at' => $cycleStart,
            'current_period_starts_at' => $cycleStart,
            'current_period_ends_at' => $cycleEnd,
            'trial_ends_at' => $cycleStart->addDays(14),
        ]);

        $proration = $this->calculator->calculateUpgradeProration($subscription, $enterprisePlan, $midDate);

        $expected = (int) round($enterprisePlan->price_cents * 0.5);
        $this->assertSame($expected, $proration);
    }

    public function test_upgrade_after_cycle_end_charges_full_price(): void
    {
        $cycleStart = CarbonImmutable::parse('2026-05-01 00:00:00');
        $cycleEnd = CarbonImmutable::parse('2026-06-01 00:00:00');
        $afterCycleDate = CarbonImmutable::parse('2026-06-02 10:00:00');

        $this->travelTo($cycleStart);

        $tenant = Tenant::factory()->create();
        $this->tenantContext->set($tenant);

        $planA = Plan::factory()->create(['price_cents' => 2000]);
        $planB = Plan::factory()->create(['price_cents' => 5000]);

        $subscription = Subscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $planA->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => $cycleStart,
            'current_period_starts_at' => $cycleStart,
            'current_period_ends_at' => $cycleEnd,
            'trial_ends_at' => null,
        ]);

        $proration = $this->calculator->calculateUpgradeProration($subscription, $planB, $afterCycleDate);

        $this->assertSame(5000, $proration);
    }

    public function test_cycle_calculations_respect_actual_calendar_months(): void
    {
        $tenant = Tenant::factory()->create();
        $this->tenantContext->set($tenant);

        $subscriptionJan = Subscription::factory()->create([
            'tenant_id' => $tenant->id,
            'current_period_starts_at' => '2026-01-01 00:00:00',
            'current_period_ends_at' => '2026-02-01 00:00:00',
        ]);

        $this->assertSame(31, $this->calculator->totalCycleDays($subscriptionJan));

        $subscriptionFeb = Subscription::factory()->create([
            'tenant_id' => $tenant->id,
            'current_period_starts_at' => '2026-02-01 00:00:00',
            'current_period_ends_at' => '2026-03-01 00:00:00',
        ]);

        $this->assertSame(28, $this->calculator->totalCycleDays($subscriptionFeb));
    }
}
