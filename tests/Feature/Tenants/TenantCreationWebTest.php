<?php

namespace Tests\Feature\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TenantCreationWebTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
    }

    public function test_user_can_view_tenants_index(): void
    {
        $user = User::factory()->create();
        $tenant = $this->createTenantAction->execute($user, 'Empresa Principal');

        $this->actingAs($user);

        $response = $this->get(route('tenants.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tenants/Index')
            ->has('tenants', 1)
            ->where('tenants.0.id', $tenant->id)
            ->where('tenants.0.is_current', true)
            ->where('canCreate', true)
        );
    }

    public function test_user_can_create_new_tenant_with_custom_slug_and_independent_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('tenants.store'), [
            'name' => 'Nova Filial Porto',
            'slug' => 'filial-porto',
            'timezone' => 'Europe/Lisbon',
            'locale' => 'pt_PT',
            'date_format' => 'd/m/Y',
            'theme' => 'dark',
            'notifications_enabled' => true,
        ]);

        $response->assertRedirect(route('onboarding.wizard.show'));

        $tenant = Tenant::query()->where('slug', 'filial-porto')->firstOrFail();
        $this->assertSame('Nova Filial Porto', $tenant->name);
        $this->assertTrue($tenant->isOwnedBy($user));
        $this->assertSame($tenant->id, session(SwitchTenantAction::SESSION_KEY));

        $this->assertDatabaseHas('tenant_user', [
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => TenantRole::Owner->value,
        ]);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant->id,
            'theme' => 'dark',
            'locale' => 'pt_PT',
        ]);
    }

    public function test_user_without_permission_cannot_create_tenant(): void
    {
        $user = User::factory()->create(['can_create_tenants' => false]);
        $this->actingAs($user);

        $response = $this->post(route('tenants.store'), [
            'name' => 'Tentativa Bloqueada',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('tenants', ['name' => 'Tentativa Bloqueada']);
    }

    public function test_user_can_update_active_tenant_settings(): void
    {
        $user = User::factory()->create();
        $tenant = $this->createTenantAction->execute($user, 'Tenant Matriz');

        $this->actingAs($user);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->get(route('tenant.settings.edit'));
        $response->assertOk();

        $updateResponse = $this->put(route('tenant.settings.update'), [
            'timezone' => 'UTC',
            'locale' => 'en',
            'date_format' => 'Y-m-d',
            'theme' => 'light',
            'notifications_enabled' => false,
            'preferences' => [
                'compact_sidebar' => true,
            ],
        ]);

        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant->id,
            'timezone' => 'UTC',
            'locale' => 'en',
            'theme' => 'light',
            'notifications_enabled' => false,
        ]);
    }
}
