<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\TenantRole;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TenantUserQuotaTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected TenantQuotaService $quotaService;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->quotaService = app(TenantQuotaService::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);
    }

    public function test_owner_is_counted_in_quota_usage_upon_tenant_creation(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Contagem');

        $this->tenantContext->set($tenant);

        $this->assertSame(1, $this->quotaService->usersUsageCount($tenant));
        $this->assertTrue($this->quotaService->canAddUser($tenant));
    }

    public function test_user_can_view_members_page_with_quota_information(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Membros');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->get(route('tenant.members.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tenants/Members')
            ->where('quota.current_users', 1)
            ->where('quota.max_users', 15)
            ->where('quota.can_add_user', true)
            ->has('members', 1)
        );
    }

    public function test_adding_members_within_quota_limit_succeeds(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Quota OK');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('tenant.members.store'), [
            'name' => 'Novo Colega',
            'email' => 'colega@teste.pt',
            'role' => TenantRole::Member->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame(2, $this->quotaService->usersUsageCount($tenant));
    }

    public function test_adding_member_beyond_plan_quota_is_forbidden(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Limite Cheio');

        $this->tenantContext->set($tenant);

        $inicialPlan = Plan::query()->where('slug', 'inicial')->firstOrFail();

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $inicialPlan): void {
            Subscription::query()->where('tenant_id', $tenant->id)->update([
                'plan_id' => $inicialPlan->id,
            ]);

            User::factory()->count(2)->create()->each(function (User $u) use ($tenant): void {
                TenantMembership::query()->create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $u->id,
                    'role' => TenantRole::Member,
                    'is_active' => true,
                    'joined_at' => now(),
                ]);
            });
        });

        $this->assertSame(3, $this->quotaService->usersUsageCount($tenant));
        $this->assertFalse($this->quotaService->canAddUser($tenant));

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('tenant.members.store'), [
            'name' => 'Utilizador Bloqueado',
            'email' => 'bloqueado@teste.pt',
            'role' => TenantRole::Member->value,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'bloqueado@teste.pt']);
    }

    public function test_unlimited_users_plan_allows_adding_members_without_restriction(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Ilimitada');

        $this->tenantContext->set($tenant);

        $empresarialPlan = Plan::query()->where('slug', 'empresarial')->firstOrFail();

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $empresarialPlan): void {
            Subscription::query()->where('tenant_id', $tenant->id)->update([
                'plan_id' => $empresarialPlan->id,
            ]);

            User::factory()->count(20)->create()->each(function (User $u) use ($tenant): void {
                TenantMembership::query()->create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $u->id,
                    'role' => TenantRole::Member,
                    'is_active' => true,
                    'joined_at' => now(),
                ]);
            });
        });

        $tenant->refresh();

        $this->assertSame(21, $this->quotaService->usersUsageCount($tenant));
        $this->assertTrue($this->quotaService->canAddUser($tenant));

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('tenant.members.store'), [
            'name' => 'Membro Vinte e Dois',
            'email' => 'membro22@teste.pt',
            'role' => TenantRole::Member->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(22, $this->quotaService->usersUsageCount($tenant));
    }

    public function test_inactive_memberships_are_not_counted_in_quota(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Inativos');

        $this->tenantContext->runWith($tenant, static function () use ($tenant): void {
            $inactiveUser = User::factory()->create();
            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $inactiveUser->id,
                'role' => TenantRole::Member,
                'is_active' => false,
                'joined_at' => now(),
            ]);
        });

        $this->assertSame(1, $this->quotaService->usersUsageCount($tenant));
    }
}
