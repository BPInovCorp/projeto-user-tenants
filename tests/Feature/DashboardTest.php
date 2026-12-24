<?php

namespace Tests\Feature;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_without_tenant_see_guided_dashboard_and_friendly_redirects(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('hasActiveTenant', false)
            ->where('canCreateTenant', true)
            ->where('metrics', null)
        );

        $this->get(route('onboarding.wizard.show'))->assertRedirect(route('tenants.index'));
        $this->get(route('subscription.billing.index'))->assertRedirect(route('tenants.index'));
        $this->get(route('tenant.members.index'))->assertRedirect(route('tenants.index'));
        $this->get(route('tenant.settings.edit'))->assertRedirect(route('tenants.index'));
    }

    public function test_authenticated_users_with_active_tenant_receive_complete_dashboard_metrics(): void
    {
        $this->seed(PlanSeeder::class);

        $user = User::factory()->create();
        $tenant = app(CreateTenantAction::class)->execute($user, 'Empresa Dashboard');

        $this->actingAs($user);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('hasActiveTenant', true)
            ->where('metrics.tenant.id', $tenant->id)
            ->where('metrics.subscription.plan_name', 'Plano Profissional')
            ->where('metrics.usage.current_users', 1)
            ->where('metrics.usage.max_users', 15)
            ->where('metrics.onboarding.total_items', 5)
            ->has('metrics.features', 5)
            ->has('metrics.recent_audit_logs', 1)
        );
    }
}
