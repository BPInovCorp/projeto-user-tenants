<?php

namespace Tests\Feature\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected TenantContext $tenantContext;

    protected CreateTenantAction $createTenantAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantContext = app(TenantContext::class);
        $this->createTenantAction = app(CreateTenantAction::class);
    }

    public function test_authorized_user_can_create_multiple_tenants_with_unique_slugs_and_owner_membership(): void
    {
        $owner = User::factory()->create(['can_create_tenants' => true]);

        $firstTenant = $this->createTenantAction->execute($owner, 'Empresa Alfa');
        $secondTenant = $this->createTenantAction->execute($owner, 'Empresa Alfa');

        $this->assertSame('empresa-alfa', $firstTenant->slug);
        $this->assertSame('empresa-alfa-2', $secondTenant->slug);
        $this->assertTrue($firstTenant->isOwnedBy($owner));
        $this->assertTrue($secondTenant->isOwnedBy($owner));
        $this->assertSame(TenantRole::Owner, $owner->roleInTenant($firstTenant));
        $this->assertSame(TenantRole::Owner, $owner->roleInTenant($secondTenant));
        $this->assertSame(2, $owner->accessibleTenants()->count());
    }

    public function test_unauthorized_user_cannot_create_tenant(): void
    {
        $user = User::factory()->create(['can_create_tenants' => false]);

        $this->assertFalse(Gate::forUser($user)->allows('create', Tenant::class));

        $this->expectException(AuthorizationException::class);

        $this->createTenantAction->execute($user, 'Tenant Bloqueado');
    }

    public function test_queries_and_creation_without_active_tenant_context_are_isolated(): void
    {
        $owner = User::factory()->create();
        $this->createTenantAction->execute($owner, 'Tenant Isolado');

        $this->tenantContext->clear();

        $this->assertCount(0, TenantSetting::query()->get());
        $this->assertCount(0, TenantMembership::query()->get());

        $this->expectException(RuntimeException::class);

        TenantSetting::query()->create([
            'timezone' => 'Europe/Lisbon',
            'locale' => 'pt_PT',
            'date_format' => 'd/m/Y',
            'theme' => 'system',
            'notifications_enabled' => true,
        ]);
    }

    public function test_queries_and_cross_tenant_creation_are_blocked_by_active_context(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $settingB = TenantSetting::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->firstOrFail();

        $this->tenantContext->set($tenantA);

        $this->assertNull(TenantSetting::query()->find($settingB->id));
        $this->assertCount(1, TenantSetting::query()->get());

        $this->expectException(RuntimeException::class);

        TenantSetting::query()->create([
            'tenant_id' => $tenantB->id,
            'timezone' => 'UTC',
            'locale' => 'en',
            'date_format' => 'Y-m-d',
            'theme' => 'dark',
            'notifications_enabled' => false,
        ]);
    }

    public function test_cross_tenant_query_and_model_updates_are_blocked(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $settingB = TenantSetting::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->firstOrFail();

        $this->tenantContext->set($tenantA);

        $affected = TenantSetting::query()
            ->whereKey($settingB->id)
            ->update(['theme' => 'dark']);

        $this->assertSame(0, $affected);
        $this->assertDatabaseHas('tenant_settings', [
            'id' => $settingB->id,
            'theme' => 'system',
        ]);

        $this->expectException(RuntimeException::class);

        $settingB->update(['theme' => 'dark']);
    }

    public function test_cross_tenant_query_and_model_deletions_are_blocked(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $settingB = TenantSetting::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->firstOrFail();

        $this->tenantContext->set($tenantA);

        $deleted = TenantSetting::query()
            ->whereKey($settingB->id)
            ->delete();

        $this->assertSame(0, $deleted);
        $this->assertDatabaseHas('tenant_settings', ['id' => $settingB->id]);

        $this->expectException(RuntimeException::class);

        $settingB->delete();
    }

    public function test_permissions_are_isolated_per_tenant_and_cannot_exceed_role_limits(): void
    {
        $user = User::factory()->create();
        $otherOwner = User::factory()->create();

        $tenantA = $this->createTenantAction->execute($user, 'Tenant Proprio');
        $tenantB = $this->createTenantAction->execute($otherOwner, 'Tenant Parceiro');

        $this->tenantContext->runWith($tenantB, static function () use ($tenantB, $user): void {
            TenantMembership::query()->create([
                'tenant_id' => $tenantB->id,
                'user_id' => $user->id,
                'role' => TenantRole::Viewer,
                'permissions' => [
                    TenantPermission::TenantView->value,
                    TenantPermission::TenantDelete->value,
                    TenantPermission::SettingsUpdate->value,
                ],
                'is_active' => true,
                'joined_at' => now(),
            ]);
        });

        $this->assertTrue($user->hasTenantPermission($tenantA, TenantPermission::TenantDelete));
        $this->assertTrue($user->hasTenantPermission($tenantB, TenantPermission::TenantView));
        $this->assertFalse($user->hasTenantPermission($tenantB, TenantPermission::TenantDelete));
        $this->assertFalse($user->hasTenantPermission($tenantB, TenantPermission::SettingsUpdate));

        $membershipB = $tenantB->membershipFor($user);
        $this->assertNotNull($membershipB);
        $this->assertSame([TenantPermission::TenantView->value], $membershipB->permissions);
    }

    public function test_policy_distinguishes_owner_from_admin_and_blocks_outsiders(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['can_create_tenants' => false]);
        $outsider = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Tenant Corporativo');

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $admin): void {
            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $admin->id,
                'role' => TenantRole::Admin,
                'permissions' => null,
                'is_active' => true,
                'joined_at' => now(),
            ]);
        });

        $this->assertTrue(Gate::forUser($owner)->allows('delete', $tenant));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $tenant));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $tenant));
        $this->assertTrue(Gate::forUser($admin)->allows('manageSettings', $tenant));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $tenant));

        $this->assertFalse(Gate::forUser($outsider)->allows('view', $tenant));
        $this->assertFalse(Gate::forUser($outsider)->allows('switch', $tenant));
        $this->assertFalse(Gate::forUser($outsider)->allows('manageSettings', $tenant));
        $this->assertFalse(Gate::forUser($outsider)->allows('delete', $tenant));
    }
}
