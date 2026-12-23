<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\UpgradeSubscriptionAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Enums\SubscriptionAuditAction;
use App\Models\Plan;
use App\Models\Scopes\TenantScope;
use App\Models\SubscriptionAuditLog;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionAuditLogTest extends TestCase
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

    public function test_audit_logs_are_automatically_recorded_across_lifecycle(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Auditoria');

        $this->tenantContext->set($tenant);

        $this->assertDatabaseHas('subscription_audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => SubscriptionAuditAction::TrialStarted->value,
        ]);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();
        $this->upgradeAction->execute($tenant, $enterprisePlan, $owner);

        $this->assertSame(2, $tenant->subscriptionAuditLogs()->count());

        $latestLog = $tenant->subscriptionAuditLogs()->first();
        $this->assertNotNull($latestLog);
        $this->assertSame(SubscriptionAuditAction::Upgraded, $latestLog->action);
        $this->assertStringContainsString('€', $latestLog->formattedProratedAmount());
    }

    public function test_audit_log_preserves_records_when_user_is_deleted(): void
    {
        $owner = User::factory()->create();
        $operator = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Preservada');

        $this->tenantContext->set($tenant);

        $enterprisePlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();
        $this->upgradeAction->execute($tenant, $enterprisePlan, $operator);

        $log = SubscriptionAuditLog::query()
            ->where('tenant_id', $tenant->id)
            ->where('action', SubscriptionAuditAction::Upgraded)
            ->firstOrFail();

        $this->assertSame($operator->id, $log->user_id);

        $operator->delete();

        $log->refresh();
        $this->assertNull($log->user_id);
        $this->assertNotNull($log->id);
    }

    public function test_audit_logs_respect_tenant_isolation(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant Alpha');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant Beta');

        $this->tenantContext->set($tenantA);

        $logsA = SubscriptionAuditLog::query()->get();
        $this->assertCount(1, $logsA);

        $logB = SubscriptionAuditLog::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->firstOrFail();

        $this->assertNull(SubscriptionAuditLog::query()->find($logB->id));
    }
}
