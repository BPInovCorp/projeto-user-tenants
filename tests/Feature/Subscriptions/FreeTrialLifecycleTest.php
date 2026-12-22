<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\CheckTrialExpirationAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Enums\SubscriptionStatus;
use App\Models\User;
use App\Services\Subscriptions\TrialNotificationService;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeTrialLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected CheckTrialExpirationAction $checkExpirationAction;

    protected TrialNotificationService $notificationService;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->checkExpirationAction = app(CheckTrialExpirationAction::class);
        $this->notificationService = app(TrialNotificationService::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_expired_free_trial_transitions_to_past_due_without_losing_history(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Trial Expirado');

        $this->tenantContext->set($tenant);

        $subscription = $tenant->subscription;
        $this->assertNotNull($subscription);
        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status);

        $this->travel(15)->days();

        $processed = $this->checkExpirationAction->execute($tenant);
        $this->assertSame(1, $processed);

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::PastDue, $subscription->status);
        $this->assertFalse($subscription->onTrial());
        $this->assertSame(1, $tenant->subscriptions()->count());
    }

    public function test_active_trial_is_not_expired_prematurely(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Trial Ativo');

        $this->tenantContext->set($tenant);

        $this->travel(5)->days();

        $processed = $this->checkExpirationAction->execute($tenant);
        $this->assertSame(0, $processed);

        $subscription = $tenant->subscription;
        $this->assertNotNull($subscription);
        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status);
        $this->assertTrue($subscription->onTrial());
    }

    public function test_notification_service_detects_approaching_expiration_and_records_warning(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Aviso Trial');

        $this->tenantContext->set($tenant);

        $this->travel(12)->days();

        $subscription = $tenant->subscription;
        $this->assertNotNull($subscription);
        $this->assertNull($subscription->trial_warning_sent_at);

        $notified = $this->notificationService->sendWarnings($tenant);
        $this->assertSame(1, $notified);

        $subscription->refresh();
        $this->assertNotNull($subscription->trial_warning_sent_at);
    }

    public function test_notification_service_prevents_duplicate_warnings(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Sem Duplicados');

        $this->tenantContext->set($tenant);

        $this->travel(12)->days();

        $firstRun = $this->notificationService->sendWarnings($tenant);
        $this->assertSame(1, $firstRun);

        $secondRun = $this->notificationService->sendWarnings($tenant);
        $this->assertSame(0, $secondRun);
    }

    public function test_global_expiration_processes_all_tenants(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $this->travel(16)->days();

        $this->tenantContext->clear();

        $processed = $this->checkExpirationAction->execute();
        $this->assertSame(2, $processed);

        $this->tenantContext->set($tenantA);
        $this->assertSame(SubscriptionStatus::PastDue, $tenantA->fresh()?->subscription?->status);

        $this->tenantContext->set($tenantB);
        $this->assertSame(SubscriptionStatus::PastDue, $tenantB->fresh()?->subscription?->status);
    }
}
