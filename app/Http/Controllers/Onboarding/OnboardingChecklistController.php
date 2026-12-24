<?php

namespace App\Http\Controllers\Onboarding;

use App\Actions\Onboarding\CompleteChecklistItemAction;
use App\Actions\Onboarding\InitializeTenantOnboardingAction;
use App\Enums\ChecklistKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\CompleteOnboardingItemRequest;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OnboardingChecklistController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected InitializeTenantOnboardingAction $initializeOnboardingAction,
        protected CompleteChecklistItemAction $completeChecklistItemAction,
    ) {}

    public function index(Request $request): InertiaResponse|RedirectResponse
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

        return Inertia::render('onboarding/Checklist', [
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
        ]);
    }

    public function completeItem(CompleteOnboardingItemRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $validated = $request->validated();
        $key = ChecklistKey::from((string) $validated['key']);

        $this->completeChecklistItemAction->execute($tenant, $key);

        return back()->with('success', 'Etapa da checklist concluída com sucesso.');
    }
}
