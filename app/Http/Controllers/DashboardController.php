<?php

namespace App\Http\Controllers;

use App\Enums\PlanFeature;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\TenantChecklistItem;
use App\Models\User;
use App\Services\Subscriptions\BillingCalculatorService;
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DashboardController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected TenantQuotaService $quotaService,
        protected BillingCalculatorService $billingCalculator,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return Inertia::render('Dashboard', [
                'hasActiveTenant' => false,
                'canCreateTenant' => $user->can_create_tenants,
                'metrics' => null,
            ]);
        }

        $membership = $user->membershipForTenant($tenant);
        $subscription = $tenant->subscription;
        $plan = $subscription?->plan;
        $pendingPlan = $subscription?->pendingPlan;

        $usersCount = $this->quotaService->usersUsageCount($tenant);
        $maxUsers = $this->quotaService->maxUsers($tenant);

        $preferences = $tenant->setting?->preferences;
        $storageUsedMb = is_array($preferences) && is_numeric($preferences['storage_used_mb'] ?? null)
            ? (int) $preferences['storage_used_mb']
            : 0;
        $maxStorageMb = $plan !== null ? $plan->max_storage_mb : 1024;

        $features = array_map(
            fn (PlanFeature $feature): array => [
                'key' => $feature->value,
                'label' => $feature->label(),
                'description' => $feature->description(),
                'enabled' => $this->quotaService->hasFeature($feature, $tenant),
            ],
            PlanFeature::cases(),
        );

        $checklistItems = TenantChecklistItem::query()->get();
        $totalChecklist = $checklistItems->count();
        $completedChecklist = $checklistItems->where('is_completed', true)->count();
        $onboardingProgress = $totalChecklist > 0
            ? (int) round(($completedChecklist / $totalChecklist) * 100)
            : 0;
        $onboarding = $tenant->onboarding;

        $recentAuditLogs = [];

        if ($tenant->isOwnedBy($user)) {
            $recentAuditLogs = $tenant->subscriptionAuditLogs()
                ->with(['fromPlan:id,name', 'toPlan:id,name'])
                ->limit(3)
                ->get()
                ->map(static fn (SubscriptionAuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action->value,
                    'action_label' => $log->action->label(),
                    'from_plan_name' => $log->fromPlan?->name,
                    'to_plan_name' => $log->toPlan?->name,
                    'prorated_amount' => $log->formattedProratedAmount(),
                    'created_at_formatted' => $log->created_at?->format('d/m/Y H:i'),
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Dashboard', [
            'hasActiveTenant' => true,
            'canCreateTenant' => $user->can_create_tenants,
            'metrics' => [
                'tenant' => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'logo_path' => $tenant->setting?->logo_path,
                    'is_owner' => $tenant->isOwnedBy($user),
                    'role_label' => $membership?->role->label(),
                ],
                'subscription' => $subscription !== null ? [
                    'plan_name' => $plan !== null ? $plan->name : 'Sem plano',
                    'plan_slug' => $plan?->slug,
                    'formatted_price' => $plan?->formattedPrice() ?? '0,00 €',
                    'status' => $subscription->status->value,
                    'status_label' => $subscription->status->label(),
                    'on_trial' => $subscription->onTrial(),
                    'trial_days_remaining' => $subscription->trialDaysRemaining(),
                    'is_trial_expiring_soon' => $this->quotaService->isTrialExpiringSoon($tenant),
                    'is_canceled' => $subscription->isCanceled(),
                    'has_pending_downgrade' => $subscription->hasPendingDowngrade(),
                    'pending_plan_name' => $pendingPlan?->name,
                    'days_remaining' => $this->billingCalculator->cycleDaysRemaining($subscription),
                    'current_period_ends_at' => $subscription->current_period_ends_at?->format('d/m/Y'),
                    'ends_at' => $subscription->ends_at?->format('d/m/Y'),
                ] : null,
                'usage' => [
                    'current_users' => $usersCount,
                    'max_users' => $maxUsers,
                    'is_unlimited_users' => $maxUsers === null,
                    'can_add_user' => $this->quotaService->canAddUser($tenant),
                    'storage_used_mb' => $storageUsedMb,
                    'max_storage_mb' => $maxStorageMb,
                ],
                'features' => $features,
                'onboarding' => [
                    'current_step' => $onboarding !== null ? $onboarding->current_step->value : 'branding',
                    'is_completed' => $onboarding !== null && $onboarding->is_completed,
                    'completed_items' => $completedChecklist,
                    'total_items' => $totalChecklist,
                    'progress_percentage' => $onboardingProgress,
                ],
                'recent_audit_logs' => $recentAuditLogs,
            ],
        ]);
    }
}
