<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\UpgradeSubscriptionAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\SubscriptionAuditAction;
use App\Enums\TenantRole;
use App\Models\Plan;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SubscriptionAuditLogWebTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected UpgradeSubscriptionAction $upgradeAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->upgradeAction = app(UpgradeSubscriptionAction::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_owner_can_view_audit_logs_page(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Auditoria Web');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();
        $this->upgradeAction->execute($tenant, $enterprisePlan, $owner);

        $response = $this->get(route('subscription.audit-logs.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('subscriptions/AuditLogs')
            ->where('tenant.id', $tenant->id)
            ->has('logs', 2)
            ->where('logs.0.action', SubscriptionAuditAction::Upgraded->value)
            ->where('logs.1.action', SubscriptionAuditAction::TrialStarted->value)
        );
    }

    public function test_non_owner_member_cannot_view_audit_logs(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Empresa Auditoria Bloqueada');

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

        $response = $this->get(route('subscription.audit-logs.index'));

        $response->assertForbidden();
    }

    public function test_audit_logs_page_respects_tenant_isolation(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();

        $tenantA = $this->createTenantAction->execute($ownerA, 'Empresa A');
        $tenantB = $this->createTenantAction->execute($ownerB, 'Empresa B');

        $this->actingAs($ownerA);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenantA->id]);

        $response = $this->get(route('subscription.audit-logs.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('subscriptions/AuditLogs')
            ->has('logs', 1)
            ->where('tenant.id', $tenantA->id)
        );
    }
}
