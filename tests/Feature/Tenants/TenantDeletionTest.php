<?php

namespace Tests\Feature\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\TenantRole;
use App\Models\Scopes\TenantScope;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantDeletionTest extends TestCase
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

    public function test_owner_can_soft_delete_tenant_while_preserving_audit_logs(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Tenant Para Eliminar');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->delete(route('tenants.destroy', ['tenant' => $tenant->id]));

        $response->assertRedirect(route('tenants.index'));
        $response->assertSessionHas('success', 'Tenant eliminado com sucesso.');

        $this->assertSoftDeleted('tenants', [
            'id' => $tenant->id,
            'is_active' => false,
        ]);

        $this->assertNull(session(SwitchTenantAction::SESSION_KEY));

        $logsCount = SubscriptionAuditLog::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->count();
        $this->assertGreaterThan(0, $logsCount);
    }

    public function test_deleting_active_tenant_switches_session_to_next_accessible_tenant(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenantA->id]);

        $response = $this->delete(route('tenants.destroy', ['tenant' => $tenantA->id]));

        $response->assertRedirect(route('tenants.index'));
        $this->assertSame($tenantB->id, session(SwitchTenantAction::SESSION_KEY));
        $this->assertSoftDeleted('tenants', ['id' => $tenantA->id]);
        $this->assertNotNull(Tenant::query()->find($tenantB->id));
    }

    public function test_deleting_secondary_tenant_preserves_current_active_session_tenant(): void
    {
        $owner = User::factory()->create();
        $tenantActive = $this->createTenantAction->execute($owner, 'Tenant Em Trabalho');
        $tenantSecondary = $this->createTenantAction->execute($owner, 'Tenant Secundario');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenantActive->id]);

        $response = $this->delete(route('tenants.destroy', ['tenant' => $tenantSecondary->id]));

        $response->assertRedirect(route('tenants.index'));
        $this->assertSame($tenantActive->id, session(SwitchTenantAction::SESSION_KEY));
        $this->assertSoftDeleted('tenants', ['id' => $tenantSecondary->id]);
        $this->assertNotNull(Tenant::query()->find($tenantActive->id));
    }

    public function test_non_owner_admin_and_outsiders_cannot_delete_tenant(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $outsider = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Tenant Protegido');

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $admin): void {
            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $admin->id,
                'role' => TenantRole::Admin,
                'is_active' => true,
                'joined_at' => now(),
            ]);
        });

        $this->actingAs($admin);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);
        $this->delete(route('tenants.destroy', ['tenant' => $tenant->id]))
            ->assertForbidden();

        $this->actingAs($outsider);
        $this->delete(route('tenants.destroy', ['tenant' => $tenant->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'deleted_at' => null,
        ]);
    }

    public function test_deleted_tenant_slug_can_be_reused_immediately_and_alias_routes_redirect(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Tenant Teste', 'tenant-teste');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $this->delete(route('tenants.destroy', ['tenant' => $tenant->id]))
            ->assertRedirect(route('tenants.index'));

        $this->get('/tenants/onboarding')->assertRedirect('/onboarding');
        $this->get('/tenants/settings')->assertRedirect('/tenant/settings');

        $this->post(route('tenants.store'), [
            'name' => 'Tenant Teste',
            'slug' => 'tenant-teste',
        ])->assertRedirect(route('onboarding.wizard.show'));

        $this->assertDatabaseHas('tenants', [
            'slug' => 'tenant-teste',
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }
}
