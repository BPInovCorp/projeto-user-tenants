<?php

namespace Tests\Feature\Onboarding;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Enums\ChecklistKey;
use App\Enums\OnboardingStep;
use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\TenantChecklistItem;
use App\Models\TenantOnboarding;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TenantOnboardingWizardTest extends TestCase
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

    public function test_user_can_view_onboarding_wizard(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Beta');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->get(route('onboarding.wizard.show'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('onboarding/Wizard')
            ->where('tenant.id', $tenant->id)
            ->where('onboarding.current_step', OnboardingStep::Branding->value)
            ->has('checklist', 5)
        );
    }

    public function test_user_can_update_branding_and_advance_step(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Cores');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->put(route('onboarding.branding.update'), [
            'primary_color' => '#6366f1',
            'secondary_color' => '#1e1b4b',
            'logo_path' => 'logos/empresa.png',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant->id,
            'primary_color' => '#6366f1',
            'secondary_color' => '#1e1b4b',
            'logo_path' => 'logos/empresa.png',
        ]);

        $onboarding = TenantOnboarding::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(OnboardingStep::Team, $onboarding->current_step);

        $brandingItem = TenantChecklistItem::query()
            ->where('tenant_id', $tenant->id)
            ->where('key', ChecklistKey::BrandingConfigured)
            ->firstOrFail();
        $this->assertTrue($brandingItem->is_completed);
    }

    public function test_user_can_invite_member_and_advance_step(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Equipa');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('onboarding.member.invite'), [
            'name' => 'Colaborador Teste',
            'email' => 'colaborador@teste.pt',
            'role' => TenantRole::Admin->value,
            'permissions' => [
                TenantPermission::MembersView->value,
                TenantPermission::SettingsView->value,
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invitedUser = User::query()->where('email', 'colaborador@teste.pt')->firstOrFail();
        $this->assertDatabaseHas('tenant_user', [
            'tenant_id' => $tenant->id,
            'user_id' => $invitedUser->id,
            'role' => TenantRole::Admin->value,
        ]);

        $onboarding = TenantOnboarding::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(OnboardingStep::Checklist, $onboarding->current_step);

        $inviteItem = TenantChecklistItem::query()
            ->where('tenant_id', $tenant->id)
            ->where('key', ChecklistKey::InviteFirstMember)
            ->firstOrFail();
        $this->assertTrue($inviteItem->is_completed);
    }

    public function test_inviting_member_with_disallowed_permissions_is_rejected(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Restrita');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('onboarding.member.invite'), [
            'name' => 'Visualizador Sem Permissao',
            'email' => 'viewer@teste.pt',
            'role' => TenantRole::Viewer->value,
            'permissions' => [
                TenantPermission::TenantDelete->value,
            ],
        ]);

        $response->assertSessionHasErrors('permissions');
        $this->assertDatabaseMissing('users', ['email' => 'viewer@teste.pt']);
    }

    public function test_user_can_skip_team_step(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Skip');

        $this->actingAs($owner);
        $this->withSession([SwitchTenantAction::SESSION_KEY => $tenant->id]);

        $response = $this->post(route('onboarding.team.skip'));

        $response->assertRedirect();
        $response->assertSessionHas('info');

        $onboarding = TenantOnboarding::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(OnboardingStep::Checklist, $onboarding->current_step);
    }
}
