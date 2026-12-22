<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantFeature
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected TenantQuotaService $quotaService,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Nenhum tenant ativo selecionado.',
                ], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, 'Nenhum tenant ativo selecionado.');
        }

        $subscription = $tenant->activeSubscription();

        if (! $subscription || ! $subscription->status->canAccessFeatures()) {
            $message = 'O período experimental do seu plano expirou. Atualize a subscrição para continuar.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, $message);
        }

        if (! $this->quotaService->hasFeature($feature, $tenant)) {
            $message = 'Esta funcionalidade requer um plano superior.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, $message);
        }

        return $next($request);
    }
}
