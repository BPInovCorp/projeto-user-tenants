<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $activeTenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->activeTenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->activeTenant;
    }

    public function id(): ?int
    {
        return $this->activeTenant?->id;
    }

    public function hasActive(): bool
    {
        return $this->activeTenant !== null;
    }

    public function clear(): void
    {
        $this->activeTenant = null;
    }

    public function runWith(?Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->activeTenant;
        $this->activeTenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->activeTenant = $previous;
        }
    }
}
