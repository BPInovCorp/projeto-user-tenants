<?php

namespace App\Http\Controllers\Onboarding;

use App\Actions\Onboarding\CompleteChecklistItemAction;
use App\Actions\Onboarding\InitializeTenantOnboardingAction;
use App\Actions\Onboarding\UpdateOnboardingStepAction;
use App\Enums\ChecklistKey;
use App\Enums\OnboardingStep;
use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\InviteOnboardingMemberRequest;
use App\Http\Requests\Onboarding\UpdateOnboardingBrandingRequest;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OnboardingWizardController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected InitializeTenantOnboardingAction $initializeOnboardingAction,
        protected CompleteChecklistItemAction $completeChecklistItemAction,
        protected UpdateOnboardingStepAction $updateStepAction,
    ) {}

    public function show(Request $request): InertiaResponse|RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        $onboarding = $this->initializeOnboardingAction->execute($tenant);

        $checklistItems = $tenant->checklistItems()
            ->get()
            ->map(static fn ($item): array => [
                'id' => $item->id,
                'key' => $item->key->value,
                'title' => $item->title,
                'description' => $item->description,
                'action_url' => $item->action_url,
                'is_completed' => $item->is_completed,
                'completed_at' => $item->completed_at?->toIso8601String(),
                'sort_order' => $item->sort_order,
            ]);

        $totalCount = $checklistItems->count();
        $completedCount = $checklistItems->where('is_completed', true)->count();
        $progressPercentage = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;

        $setting = TenantSetting::query()->firstOrCreate(['tenant_id' => $tenant->id]);

        return Inertia::render('onboarding/Wizard', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'onboarding' => [
                'current_step' => $onboarding->current_step->value,
                'is_completed' => $onboarding->is_completed,
                'completed_at' => $onboarding->completed_at?->toIso8601String(),
                'progress_percentage' => $progressPercentage,
                'total_items' => $totalCount,
                'completed_items' => $completedCount,
            ],
            'checklist' => $checklistItems->values()->all(),
            'branding' => [
                'primary_color' => $setting->primary_color,
                'secondary_color' => $setting->secondary_color,
                'logo_path' => $setting->logo_path,
            ],
        ]);
    }

    public function updateBranding(UpdateOnboardingBrandingRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $validated = $request->validated();

        $setting = TenantSetting::query()->firstOrCreate(['tenant_id' => $tenant->id]);
        $logoFile = $request->file('logo');
        $logoPath = $setting->logo_path;

        if ($logoFile instanceof UploadedFile) {
            if ($logoPath !== null && str_starts_with($logoPath, '/storage/')) {
                Storage::disk('public')->delete(substr($logoPath, strlen('/storage/')));
            }

            $storedPath = $logoFile->store('tenants/'.$tenant->id.'/logos', 'public');
            $logoPath = is_string($storedPath) ? '/storage/'.$storedPath : $logoPath;
        } elseif (isset($validated['logo_path']) && is_string($validated['logo_path']) && trim($validated['logo_path']) !== '') {
            $logoPath = trim($validated['logo_path']);
        }

        $setting->update([
            'primary_color' => (string) $validated['primary_color'],
            'secondary_color' => (string) $validated['secondary_color'],
            'logo_path' => $logoPath,
        ]);

        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::BrandingConfigured);
        $this->updateStepAction->execute($tenant, OnboardingStep::Team);

        return back()->with('success', 'Identidade e branding configurados com sucesso.');
    }

    public function inviteMember(InviteOnboardingMemberRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $validated = $request->validated();

        $invitedUser = User::query()->firstOrCreate(
            ['email' => (string) $validated['email']],
            [
                'name' => (string) $validated['name'],
                'password' => Hash::make(Str::random(32)),
                'can_create_tenants' => false,
            ],
        );

        $role = TenantRole::from((string) $validated['role']);
        $permissions = isset($validated['permissions']) && is_array($validated['permissions'])
            ? array_values(array_filter($validated['permissions'], 'is_string'))
            : null;

        TenantMembership::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $invitedUser->id,
            ],
            [
                'role' => $role,
                'permissions' => $permissions,
                'is_active' => true,
                'joined_at' => now(),
            ],
        );

        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::InviteFirstMember);
        $this->updateStepAction->execute($tenant, OnboardingStep::Checklist);

        return back()->with('success', 'Membro convidado e adicionado à organização com sucesso.');
    }

    public function skipTeamStep(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        $this->updateStepAction->execute($tenant, OnboardingStep::Checklist);

        return back()->with('info', 'Passo de convite ignorado. Poderá convidar membros mais tarde.');
    }
}
