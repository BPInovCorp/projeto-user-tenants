<?php

namespace Tests\Feature\Onboarding;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\ChecklistKey;
use App\Models\TenantChecklistItem;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TenantOnboardingChecklistWebTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->tenantContext = app(TenantContext::class);
    }

    public function test_user_can_view_dedicated_checklist_page(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Checklist');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->get(route('onboarding.checklist.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('onboarding/Checklist')
            ->where('tenant.id', $tenant->id)
            ->has('checklist', 5)
        );
    }

    public function test_user_can_complete_checklist_item_via_web(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Acoes');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('onboarding.checklist.complete'), [
            'key' => ChecklistKey::PreferencesConfigured->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $item = TenantChecklistItem::query()
            ->where('tenant_id', $tenant->id)
            ->where('key', ChecklistKey::PreferencesConfigured)
            ->firstOrFail();

        $this->assertTrue($item->is_completed);
        $this->assertNotNull($item->completed_at);
    }

    public function test_completing_item_with_invalid_key_fails_validation(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Invalida');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('onboarding.checklist.complete'), [
            'key' => 'chave_inexistente',
        ]);

        $response->assertSessionHasErrors('key');
    }

    public function test_outsider_cannot_view_or_complete_onboarding(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        $tenant = $this->createTenantAction->execute($owner, 'Tenant Isolado');

        $this->actingAs($outsider);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('onboarding.checklist.complete'), [
            'key' => ChecklistKey::ExploreDashboard->value,
        ]);

        $response->assertForbidden();
    }
}
