<?php

namespace Tests\Feature\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected TenantContext $tenantContext;

    protected CreateTenantAction $createTenantAction;

    protected SwitchTenantAction $switchTenantAction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantContext = app(TenantContext::class);
        $this->createTenantAction = app(CreateTenantAction::class);
        $this->switchTenantAction = app(SwitchTenantAction::class);

        Route::middleware(['web', 'auth'])->get('/_test/web-context', function (): JsonResponse {
            return response()->json([
                'tenant_id' => app(TenantContext::class)->id(),
            ]);
        });

        Route::middleware(['web', 'auth'])->post('/_test/web-switch/{tenant}', function (Request $request, Tenant $tenant): JsonResponse {
            $user = $request->user();
            assert($user instanceof User);

            $switched = app(SwitchTenantAction::class)->execute($user, $tenant, $request->session());

            return response()->json([
                'tenant_id' => $switched->id,
            ]);
        });

        Route::middleware(['api', 'auth:sanctum', 'tenant.api'])->get('/_test/api-context', function (): JsonResponse {
            $context = app(TenantContext::class);
            $setting = TenantSetting::query()->firstOrFail();

            return response()->json([
                'tenant_id' => $context->id(),
                'tenant_slug' => $context->get()?->slug,
                'setting_tenant_id' => $setting->tenant_id,
                'theme' => $setting->theme,
            ]);
        });
    }

    public function test_web_middleware_resolves_and_persists_switched_tenant_in_session_without_relogin(): void
    {
        $user = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($user, 'Tenant Primeiro');
        $tenantB = $this->createTenantAction->execute($user, 'Tenant Segundo');

        $this->actingAs($user);

        $this->getJson('/_test/web-context')
            ->assertOk()
            ->assertJson(['tenant_id' => $tenantA->id]);

        $this->postJson('/_test/web-switch/'.$tenantB->id)
            ->assertOk()
            ->assertJson(['tenant_id' => $tenantB->id]);

        $this->assertAuthenticatedAs($user);

        $this->getJson('/_test/web-context')
            ->assertOk()
            ->assertJson(['tenant_id' => $tenantB->id]);
    }

    public function test_web_middleware_falls_back_when_session_tenant_becomes_inaccessible(): void
    {
        $user = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($user, 'Tenant Acessivel');
        $tenantB = $this->createTenantAction->execute($user, 'Tenant Desativado');

        $this->actingAs($user);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenantB->id]);

        $tenantB->update(['is_active' => false]);

        $this->getJson('/_test/web-context')
            ->assertOk()
            ->assertJson(['tenant_id' => $tenantA->id]);
    }

    public function test_api_middleware_requires_x_tenant_header(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/_test/api-context')
            ->assertBadRequest()
            ->assertJson(['message' => 'Cabeçalho X-Tenant obrigatório.']);
    }

    public function test_api_middleware_returns_not_found_when_tenant_does_not_exist_or_is_inactive(): void
    {
        $user = User::factory()->create();
        $inactiveTenant = $this->createTenantAction->execute($user, 'Tenant Inativo');
        $inactiveTenant->update(['is_active' => false]);

        Sanctum::actingAs($user);

        $this->withHeaders(['X-Tenant' => 'slug-inexistente'])
            ->getJson('/_test/api-context')
            ->assertNotFound()
            ->assertJson(['message' => 'Tenant não encontrado ou inativo.']);

        $this->withHeaders(['X-Tenant' => $inactiveTenant->slug])
            ->getJson('/_test/api-context')
            ->assertNotFound()
            ->assertJson(['message' => 'Tenant não encontrado ou inativo.']);
    }

    public function test_api_middleware_forbids_non_members_and_inactive_memberships(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $inactiveMember = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Tenant Restrito');

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $inactiveMember): void {
            TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $inactiveMember->id,
                'role' => TenantRole::Member,
                'permissions' => null,
                'is_active' => false,
                'joined_at' => now(),
            ]);
        });

        Sanctum::actingAs($outsider);
        $this->withHeaders(['X-Tenant' => $tenant->slug])
            ->getJson('/_test/api-context')
            ->assertForbidden()
            ->assertJson(['message' => 'Não tem autorização para aceder a este tenant.']);

        Sanctum::actingAs($inactiveMember);
        $this->withHeaders(['X-Tenant' => $tenant->slug])
            ->getJson('/_test/api-context')
            ->assertForbidden()
            ->assertJson(['message' => 'Não tem autorização para aceder a este tenant.']);
    }

    public function test_api_middleware_establishes_isolated_context_by_slug_and_id(): void
    {
        $user = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($user, 'Tenant Alfa', null, ['theme' => 'light']);
        $tenantB = $this->createTenantAction->execute($user, 'Tenant Beta', null, ['theme' => 'dark']);

        Sanctum::actingAs($user);

        $this->withHeaders(['X-Tenant' => $tenantA->slug])
            ->getJson('/_test/api-context')
            ->assertOk()
            ->assertJson([
                'tenant_id' => $tenantA->id,
                'tenant_slug' => $tenantA->slug,
                'setting_tenant_id' => $tenantA->id,
                'theme' => 'light',
            ]);

        $this->withHeaders(['X-Tenant' => (string) $tenantB->id])
            ->getJson('/_test/api-context')
            ->assertOk()
            ->assertJson([
                'tenant_id' => $tenantB->id,
                'tenant_slug' => $tenantB->slug,
                'setting_tenant_id' => $tenantB->id,
                'theme' => 'dark',
            ]);
    }
}
