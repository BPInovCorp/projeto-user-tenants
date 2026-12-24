<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\CancelSubscriptionAction;
use App\Actions\Subscriptions\ScheduleDowngradeAction;
use App\Actions\Subscriptions\UpgradeSubscriptionAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\SubscriptionAuditAction;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantRole;
use App\Models\Plan;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\TestCase;

class SubscriptionWebBillingTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_user_can_view_billing_page_with_plans_and_cycle_data(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Billing Web');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->get(route('subscription.billing.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('subscriptions/Billing')
            ->where('tenant.id', $tenant->id)
            ->where('tenant.is_owner', true)
            ->has('plans', 3)
            ->where('cycle.status', SubscriptionStatus::Trialing->value)
        );
    }

    public function test_owner_can_execute_upgrade_via_web(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Web Upgrade');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();

        $response = $this->post(route('subscription.billing.upgrade'), [
            'plan_id' => $enterprisePlan->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Subscrição atualizada com sucesso.');

        $this->assertSame($enterprisePlan->id, $tenant->fresh()?->subscription?->plan_id);
    }

    public function test_owner_can_schedule_downgrade_via_web(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Web Downgrade');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $inicialPlan = Plan::query()->where('slug', 'inicial')->firstOrFail();

        $response = $this->post(route('subscription.billing.downgrade'), [
            'plan_id' => $inicialPlan->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Downgrade agendado para o final do ciclo de faturação corrente.');

        $this->assertSame($inicialPlan->id, $tenant->fresh()?->subscription?->pending_plan_id);
    }

    public function test_owner_can_cancel_subscription_via_web(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Web Cancel');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('subscription.billing.cancel'));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Subscrição cancelada com sucesso.');

        $this->assertSame(SubscriptionStatus::Canceled, $tenant->fresh()?->subscription?->status);
    }

    public function test_non_owner_member_cannot_modify_subscription(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Empresa Restrita Membro');

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $member): void {
            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $member->id,
                'role' => TenantRole::Admin,
                'is_active' => true,
                'joined_at' => now(),
            ]);
        });

        $this->actingAs($member);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();

        $upgradeResponse = $this->post(route('subscription.billing.upgrade'), [
            'plan_id' => $enterprisePlan->id,
        ]);
        $upgradeResponse->assertForbidden();

        $cancelResponse = $this->post(route('subscription.billing.cancel'));
        $cancelResponse->assertForbidden();
    }

    public function test_canceled_subscription_blocks_subsequent_upgrades_and_downgrades_in_web_and_domain(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Cancelamento Irreversivel');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        app(CancelSubscriptionAction::class)->execute($tenant, $owner);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();
        $inicialPlan = Plan::query()->where('slug', 'inicial')->firstOrFail();

        $this->post(route('subscription.billing.upgrade'), [
            'plan_id' => $enterprisePlan->id,
        ])->assertSessionHasErrors('plan_id');

        $this->post(route('subscription.billing.downgrade'), [
            'plan_id' => $inicialPlan->id,
        ])->assertSessionHasErrors('plan_id');

        try {
            app(UpgradeSubscriptionAction::class)->execute($tenant, $enterprisePlan, $owner);
            $this->fail('Era esperada exceção ao tentar fazer upgrade de uma subscrição cancelada.');
        } catch (RuntimeException $exception) {
            $this->assertSame('A subscrição encontra-se cancelada. Esta ação não é reversível.', $exception->getMessage());
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('A subscrição encontra-se cancelada. Esta ação não é reversível.');

        app(ScheduleDowngradeAction::class)->execute($tenant, $inicialPlan, $owner);
    }

    public function test_owner_can_apply_immediate_downgrade_and_is_blocked_when_members_exceed_limit(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Downgrade Imediato');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $inicialPlan = Plan::query()->where('slug', 'inicial')->firstOrFail();

        $this->tenantContext->runWith($tenant, static function () use ($tenant): void {
            User::factory()->count(3)->create()->each(function (User $member) use ($tenant): void {
                TenantMembership::query()->create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $member->id,
                    'role' => TenantRole::Member,
                    'is_active' => true,
                    'joined_at' => now(),
                ]);
            });
        });

        $this->post(route('subscription.billing.downgrade.immediate'), [
            'plan_id' => $inicialPlan->id,
        ])->assertSessionHasErrors('plan_id');

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $owner): void {
            TenantMembership::query()
                ->where('tenant_id', $tenant->id)
                ->where('user_id', '!=', $owner->id)
                ->update(['is_active' => false]);
        });

        $this->post(route('subscription.billing.downgrade.immediate'), [
            'plan_id' => $inicialPlan->id,
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Downgrade aplicado imediatamente com sucesso.');

        $this->assertSame($inicialPlan->id, $tenant->fresh()?->subscription?->plan_id);
        $this->assertDatabaseHas('subscription_audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => SubscriptionAuditAction::DowngradeApplied->value,
            'to_plan_id' => $inicialPlan->id,
        ]);
    }
}
