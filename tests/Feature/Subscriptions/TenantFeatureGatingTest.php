<?php

namespace Tests\Feature\Subscriptions;

use App\Actions\Subscriptions\StartTrialSubscriptionAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\PlanFeature;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantFeatureGatingTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected StartTrialSubscriptionAction $startTrialAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->startTrialAction = app(StartTrialSubscriptionAction::class);
        $this->tenantContext = app(TenantContext::class);

        $this->seed(PlanSeeder::class);

        Route::middleware(['web', 'auth', 'tenant.feature:api_access'])
            ->get('/_test/feature-api-access', static function (): JsonResponse {
                return response()->json(['allowed' => true]);
            });

        Route::middleware(['web', 'auth', 'tenant.feature:advanced_branding'])
            ->get('/_test/feature-branding', static function (): JsonResponse {
                return response()->json(['allowed' => true]);
            });
    }

    public function test_tenant_on_professional_plan_can_access_allowed_features(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Pro');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->getJson('/_test/feature-branding');
        $response->assertOk()
            ->assertJson(['allowed' => true]);

        $this->assertTrue(Gate::forUser($owner)->allows('access-feature', PlanFeature::AdvancedBranding->value));
    }

    public function test_tenant_cannot_access_feature_not_included_in_plan(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Pro');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->getJson('/_test/feature-api-access');
        $response->assertForbidden()
            ->assertJson(['message' => 'Esta funcionalidade requer um plano superior.']);

        $this->assertFalse(Gate::forUser($owner)->allows('access-feature', PlanFeature::ApiAccess->value));
    }

    public function test_tenant_with_expired_subscription_is_blocked_from_all_features(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Expirada');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $this->tenantContext->runWith($tenant, static function () use ($tenant): void {
            $tenant->subscription?->update([
                'status' => SubscriptionStatus::PastDue,
            ]);
        });

        $response = $this->getJson('/_test/feature-branding');
        $response->assertForbidden()
            ->assertJson(['message' => 'O período experimental do seu plano expirou. Atualize a subscrição para continuar.']);
    }

    public function test_feature_gating_respects_tenant_switching(): void
    {
        $owner = User::factory()->create();
        $tenantPro = $this->createTenantAction->execute($owner, 'Tenant Pro');
        $tenantInicial = $this->createTenantAction->execute($owner, 'Tenant Inicial');

        $inicialPlan = Plan::query()->where('slug', 'inicial')->firstOrFail();

        $this->tenantContext->runWith($tenantInicial, static function () use ($tenantInicial, $inicialPlan): void {
            Subscription::query()->where('tenant_id', $tenantInicial->id)->update([
                'plan_id' => $inicialPlan->id,
            ]);
        });

        $this->actingAs($owner);

        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenantPro->id]);
        $this->getJson('/_test/feature-branding')->assertOk();

        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenantInicial->id]);
        $this->getJson('/_test/feature-branding')
            ->assertForbidden()
            ->assertJson(['message' => 'Esta funcionalidade requer um plano superior.']);
    }
}
