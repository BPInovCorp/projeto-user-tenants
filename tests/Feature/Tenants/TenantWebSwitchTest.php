<?php

namespace Tests\Feature\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantWebSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
    }

    public function test_guest_is_redirected_to_login_when_switching_tenant(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Tenant Alfa');

        $response = $this->post(route('tenants.switch', ['tenant' => $tenant->id]));

        $response->assertRedirect(route('login'));
    }

    public function test_user_can_switch_tenant_without_relogin_and_updates_session(): void
    {
        $user = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($user, 'Tenant Alfa');
        $tenantB = $this->createTenantAction->execute($user, 'Tenant Beta');

        $this->actingAs($user);

        $response = $this->post(route('tenants.switch', ['tenant' => $tenantB->id]));

        $response->assertSessionHas(SwitchTenantAction::SESSION_KEY, $tenantB->id);
        $response->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);

        $this->post(route('tenants.switch', ['tenant' => $tenantA->id]));
        $this->assertSame($tenantA->id, session(SwitchTenantAction::SESSION_KEY));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_switch_to_unauthorized_tenant(): void
    {
        $user = User::factory()->create();
        $otherOwner = User::factory()->create();

        $this->createTenantAction->execute($user, 'Tenant Proprio');
        $foreignTenant = $this->createTenantAction->execute($otherOwner, 'Tenant Alheio');

        $this->actingAs($user);

        $response = $this->post(route('tenants.switch', ['tenant' => $foreignTenant->id]));

        $response->assertForbidden();
        $this->assertNotSame($foreignTenant->id, session(SwitchTenantAction::SESSION_KEY));
    }

    public function test_user_cannot_switch_to_inactive_tenant(): void
    {
        $user = User::factory()->create();
        $tenant = $this->createTenantAction->execute($user, 'Tenant Suspenso');
        $tenant->update(['is_active' => false]);

        $this->actingAs($user);

        $response = $this->post(route('tenants.switch', ['tenant' => $tenant->id]));

        $response->assertForbidden();
    }
}
