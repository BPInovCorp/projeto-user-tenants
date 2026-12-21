<?php

namespace Database\Factories;

use App\Enums\ChecklistKey;
use App\Models\Tenant;
use App\Models\TenantChecklistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantChecklistItem>
 */
class TenantChecklistItemFactory extends Factory
{
    protected $model = TenantChecklistItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $defaultKey = ChecklistKey::OrganizationCreated;

        return [
            'tenant_id' => Tenant::factory(),
            'key' => $defaultKey,
            'title' => $defaultKey->title(),
            'description' => $defaultKey->description(),
            'action_url' => $defaultKey->defaultActionUrl(),
            'is_completed' => false,
            'completed_at' => null,
            'sort_order' => $defaultKey->defaultOrder(),
        ];
    }

    public function completed(): static
    {
        return $this->state(static fn (): array => [
            'is_completed' => true,
            'completed_at' => now(),
        ]);
    }

    public function forItem(ChecklistKey $key): static
    {
        return $this->state(static fn (): array => [
            'key' => $key,
            'title' => $key->title(),
            'description' => $key->description(),
            'action_url' => $key->defaultActionUrl(),
            'sort_order' => $key->defaultOrder(),
        ]);
    }
}
