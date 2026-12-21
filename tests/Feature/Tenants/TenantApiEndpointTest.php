<?php

namespace Tests\Feature\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Enums\TenantRole;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantApiEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
    }

    public function test_api_current_tenant_returns_context_data_with_valid_header(): void
    {
        $user = User::factory()->create();
        $tenant = $this->createTenantAction->execute($user, 'API Tenant', 'api-tenant', [
            'theme' => 'dark',
            'locale' => 'pt_PT',
        ]);

        Sanctum::actingAs($user);

        $response = $this->withHeaders(['X-Tenant' => $tenant->slug])
            ->getJson(route('api.tenant.current'));

        $response->assertOk()
            ->assertJson([
                'id' => $tenant->id,
                'name' => 'API Tenant',
                'slug' => 'api-tenant',
                'is_owner' => true,
                'role' => TenantRole::Owner->value,
                'settings' => [
                    'theme' => 'dark',
                    'locale' => 'pt_PT',
                ],
            ]);
    }

    public function test_api_current_tenant_blocks_unauthorized_access_attempt_via_header(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Tenant Confidencial');

        Sanctum::actingAs($intruder);

        $response = $this->withHeaders(['X-Tenant' => $tenant->slug])
            ->getJson(route('api.tenant.current'));

        $response->assertForbidden()
            ->assertJson(['message' => 'Não tem autorização para aceder a este tenant.']);
    }

    public function test_api_endpoints_fail_when_x_tenant_header_is_missing(): void
    {
        $user = User::factory()->create();
        $this->createTenantAction->execute($user, 'Tenant Teste');

        Sanctum::actingAs($user);

        $this->getJson(route('api.tenant.current'))
            ->assertBadRequest()
            ->assertJson(['message' => 'Cabeçalho X-Tenant obrigatório.']);

        $this->getJson(route('api.tenant.settings.show'))
            ->assertBadRequest()
            ->assertJson(['message' => 'Cabeçalho X-Tenant obrigatório.']);
    }

    public function test_api_tenant_settings_can_be_retrieved_and_updated_with_isolation(): void
    {
        $user = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($user, 'Tenant A', 'tenant-a', ['theme' => 'light']);
        $tenantB = $this->createTenantAction->execute($user, 'Tenant B', 'tenant-b', ['theme' => 'dark']);

        Sanctum::actingAs($user);

        $this->withHeaders(['X-Tenant' => $tenantA->slug])
            ->getJson(route('api.tenant.settings.show'))
            ->assertOk()
            ->assertJson([
                'tenant_id' => $tenantA->id,
                'theme' => 'light',
            ]);

        $updateResponse = $this->withHeaders(['X-Tenant' => $tenantA->slug])
            ->putJson(route('api.tenant.settings.update'), [
                'timezone' => 'UTC',
                'locale' => 'en',
                'date_format' => 'Y-m-d',
                'theme' => 'dark',
                'notifications_enabled' => false,
            ]);

        $updateResponse->assertOk()
            ->assertJson([
                'message' => 'Configurações atualizadas com sucesso.',
                'settings' => [
                    'tenant_id' => $tenantA->id,
                    'timezone' => 'UTC',
                    'locale' => 'en',
                    'theme' => 'dark',
                ],
            ]);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenantA->id,
            'theme' => 'dark',
        ]);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenantB->id,
            'theme' => 'dark',
            'locale' => 'pt_PT',
        ]);
    }

    public function test_api_tenant_settings_update_blocks_members_without_settings_permission(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Tenant Protegido');

        app(TenantContext::class)->runWith($tenant, static function () use ($tenant, $viewer): void {
            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $viewer->id,
                'role' => TenantRole::Viewer,
                'permissions' => null,
                'is_active' => true,
                'joined_at' => now(),
            ]);
        });

        Sanctum::actingAs($viewer);

        $response = $this->withHeaders(['X-Tenant' => $tenant->slug])
            ->putJson(route('api.tenant.settings.update'), [
                'timezone' => 'Europe/Lisbon',
                'locale' => 'pt_PT',
                'date_format' => 'd/m/Y',
                'theme' => 'dark',
                'notifications_enabled' => true,
            ]);

        $response->assertForbidden();
    }
}
