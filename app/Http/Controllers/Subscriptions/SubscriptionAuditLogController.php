<?php

namespace App\Http\Controllers\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SubscriptionAuditLogController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function index(Request $request): InertiaResponse|RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        $user = $request->user();

        if (! $user instanceof User || ! $tenant->isOwnedBy($user)) {
            abort(403, 'Não tem permissão para aceder aos registos de auditoria deste tenant.');
        }

        $logs = $tenant->subscriptionAuditLogs()
            ->with(['user:id,name,email', 'fromPlan:id,name', 'toPlan:id,name'])
            ->get()
            ->map(static fn (SubscriptionAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action->value,
                'action_label' => $log->action->label(),
                'from_plan_name' => $log->fromPlan?->name,
                'to_plan_name' => $log->toPlan?->name,
                'prorated_amount' => $log->formattedProratedAmount(),
                'user_name' => $log->user ? $log->user->name : 'Sistema',
                'description' => $log->description,
                'created_at' => $log->created_at?->toIso8601String(),
                'created_at_formatted' => $log->created_at?->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('subscriptions/AuditLogs', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'logs' => $logs->values()->all(),
        ]);
    }
}
