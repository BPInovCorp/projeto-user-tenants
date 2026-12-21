<?php

namespace Database\Factories;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'owner_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(static fn (): array => [
            'is_active' => false,
        ]);
    }

    public function configure(): static
    {
        return $this->afterCreating(static function (Tenant $tenant): void {
            app(TenantContext::class)->runWith($tenant, static function () use ($tenant): void {
                TenantMembership::query()->firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'user_id' => $tenant->owner_id,
                    ],
                    [
                        'role' => TenantRole::Owner,
                        'permissions' => null,
                        'is_active' => true,
                        'joined_at' => now(),
                    ],
                );
            });
        });
    }
}
