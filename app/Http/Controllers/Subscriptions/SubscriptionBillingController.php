<?php

namespace App\Http\Controllers\Subscriptions;

use App\Actions\Subscriptions\ApplyImmediateDowngradeAction;
use App\Actions\Subscriptions\CancelSubscriptionAction;
use App\Actions\Subscriptions\ScheduleDowngradeAction;
use App\Actions\Subscriptions\UpgradeSubscriptionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\DowngradeSubscriptionRequest;
use App\Http\Requests\Subscriptions\UpgradeSubscriptionRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscriptions\BillingCalculatorService;
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use RuntimeException;

class SubscriptionBillingController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected BillingCalculatorService $calculator,
        protected TenantQuotaService $quotaService,
        protected UpgradeSubscriptionAction $upgradeAction,
        protected ScheduleDowngradeAction $downgradeAction,
        protected ApplyImmediateDowngradeAction $immediateDowngradeAction,
        protected CancelSubscriptionAction $cancelAction,
    ) {}

    public function index(Request $request): InertiaResponse|RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        $user = $request->user();
        assert($user instanceof User);

        $subscription = $tenant->subscription;
        $currentPlan = $subscription?->plan;
        $pendingPlan = $subscription?->pendingPlan;
        $usersCount = $this->quotaService->usersUsageCount($tenant);

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Plan $plan) use ($subscription, $currentPlan, $pendingPlan, $usersCount): array {
                $isCurrent = $currentPlan instanceof Plan && $currentPlan->id === $plan->id;
                $isPending = $pendingPlan instanceof Plan && $pendingPlan->id === $plan->id;
                $isUpgrade = $currentPlan instanceof Plan && $plan->price_cents > $currentPlan->price_cents;
                $isDowngrade = $currentPlan instanceof Plan && $plan->price_cents < $currentPlan->price_cents;

                $proratedCents = null;
                $formattedProrated = null;

                if ($isUpgrade || $isDowngrade) {
                    $proratedCents = $this->calculator->calculateUpgradeProration($subscription, $plan);
                    $symbol = $plan->currency === 'EUR' ? '€' : $plan->currency;
                    $formattedProrated = number_format($proratedCents / 100, 2, ',', ' ').' '.$symbol;
                }

                $canApplyImmediateDowngrade = $isDowngrade
                    && ($plan->max_users === null || $usersCount <= $plan->max_users);

                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'slug' => $plan->slug,
                    'description' => $plan->description,
                    'price_cents' => $plan->price_cents,
                    'formatted_price' => $plan->formattedPrice(),
                    'billing_period' => $plan->billing_period,
                    'max_users' => $plan->max_users,
                    'is_unlimited_users' => $plan->hasUnlimitedUsers(),
                    'features' => $plan->features ?? [],
                    'is_current' => $isCurrent,
                    'is_pending_downgrade' => $isPending,
                    'is_upgrade' => $isUpgrade,
                    'is_downgrade' => $isDowngrade,
                    'can_apply_immediate_downgrade' => $canApplyImmediateDowngrade,
                    'prorated_amount_cents' => $proratedCents,
                    'formatted_prorated_amount' => $formattedProrated,
                ];
            });

        $cycleInfo = $subscription ? [
            'status' => $subscription->status->value,
            'status_label' => $subscription->status->label(),
            'starts_at' => $subscription->starts_at->toIso8601String(),
            'current_period_starts_at' => $subscription->current_period_starts_at?->toIso8601String(),
            'current_period_ends_at' => $subscription->current_period_ends_at?->toIso8601String(),
            'ends_at' => $subscription->ends_at?->toIso8601String(),
            'canceled_at' => $subscription->canceled_at?->toIso8601String(),
            'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
            'on_trial' => $subscription->onTrial(),
            'is_canceled' => $subscription->isCanceled(),
            'has_pending_downgrade' => $subscription->hasPendingDowngrade(),
            'days_remaining' => $this->calculator->cycleDaysRemaining($subscription),
            'pending_plan' => $pendingPlan ? [
                'id' => $pendingPlan->id,
                'name' => $pendingPlan->name,
                'formatted_price' => $pendingPlan->formattedPrice(),
            ] : null,
        ] : null;

        return Inertia::render('subscriptions/Billing', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'is_owner' => $tenant->isOwnedBy($user),
            ],
            'plans' => $plans->values()->all(),
            'cycle' => $cycleInfo,
        ]);
    }

    public function upgrade(UpgradeSubscriptionRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $user = $request->user();
        assert($user instanceof User);

        $validated = $request->validated();
        $plan = Plan::query()->findOrFail((int) $validated['plan_id']);

        $this->upgradeAction->execute($tenant, $plan, $user);

        return back()->with('success', 'Subscrição atualizada com sucesso.');
    }

    public function downgrade(DowngradeSubscriptionRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $user = $request->user();
        assert($user instanceof User);

        $validated = $request->validated();
        $plan = Plan::query()->findOrFail((int) $validated['plan_id']);

        $this->downgradeAction->execute($tenant, $plan, $user);

        return back()->with('success', 'Downgrade agendado para o final do ciclo de faturação corrente.');
    }

    public function downgradeImmediate(DowngradeSubscriptionRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $user = $request->user();
        assert($user instanceof User);

        $validated = $request->validated();
        $plan = Plan::query()->findOrFail((int) $validated['plan_id']);

        try {
            $this->immediateDowngradeAction->execute($tenant, $plan, $user);
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['plan_id' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Downgrade aplicado imediatamente com sucesso.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        $user = $request->user();

        if (! $user instanceof User || ! $tenant->isOwnedBy($user)) {
            abort(403, 'Não tem permissão para alterar a subscrição deste tenant.');
        }

        $this->cancelAction->execute($tenant, $user);

        return back()->with('success', 'Subscrição cancelada com sucesso.');
    }
}
