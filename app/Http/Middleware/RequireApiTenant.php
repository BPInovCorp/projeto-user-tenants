<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireApiTenant
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            $this->tenantContext->clear();

            return response()->json([
                'message' => 'Não autenticado.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $headerValue = $request->header('X-Tenant');

        if (! is_string($headerValue) || trim($headerValue) === '') {
            $this->tenantContext->clear();

            return response()->json([
                'message' => 'Cabeçalho X-Tenant obrigatório.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $identifier = trim($headerValue);

        $tenant = ctype_digit($identifier)
            ? Tenant::query()->where('id', (int) $identifier)->orWhere('slug', $identifier)->first()
            : Tenant::query()->where('slug', $identifier)->first();

        if (! $tenant instanceof Tenant || ! $tenant->is_active) {
            $this->tenantContext->clear();

            return response()->json([
                'message' => 'Tenant não encontrado ou inativo.',
            ], Response::HTTP_NOT_FOUND);
        }

        $membership = $tenant->membershipFor($user);

        if ($membership === null || ! $membership->is_active) {
            $this->tenantContext->clear();

            return response()->json([
                'message' => 'Não tem autorização para aceder a este tenant.',
            ], Response::HTTP_FORBIDDEN);
        }

        $this->tenantContext->set($tenant);

        return $next($request);
    }
}
