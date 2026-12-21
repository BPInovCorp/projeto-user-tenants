<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(static function (Model $model): void {
            $activeTenantId = app(TenantContext::class)->id();

            if ($activeTenantId === null) {
                throw new RuntimeException('Contexto de tenant ativo obrigatório para criar este registo.');
            }

            $modelTenantId = $model->getAttribute('tenant_id');

            if ($modelTenantId === null) {
                $model->setAttribute('tenant_id', $activeTenantId);

                return;
            }

            if (! is_numeric($modelTenantId) || (int) $modelTenantId !== $activeTenantId) {
                throw new RuntimeException('Não é permitido criar registos fora do contexto do tenant ativo.');
            }
        });

        static::updating(static function (Model $model): void {
            $activeTenantId = app(TenantContext::class)->id();
            $currentTenantId = $model->getAttribute('tenant_id');
            $originalTenantId = $model->getOriginal('tenant_id');

            if (
                $activeTenantId === null
                || ! is_numeric($currentTenantId)
                || ! is_numeric($originalTenantId)
                || (int) $currentTenantId !== $activeTenantId
                || (int) $originalTenantId !== $activeTenantId
            ) {
                throw new RuntimeException('Não é permitido atualizar registos fora do contexto do tenant ativo.');
            }
        });

        static::deleting(static function (Model $model): void {
            $activeTenantId = app(TenantContext::class)->id();
            $modelTenantId = $model->getAttribute('tenant_id');

            if ($activeTenantId === null || ! is_numeric($modelTenantId) || (int) $modelTenantId !== $activeTenantId) {
                throw new RuntimeException('Não é permitido eliminar registos fora do contexto do tenant ativo.');
            }
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
