<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSetting>
 */
class TenantSettingFactory extends Factory
{
    protected $model = TenantSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'timezone' => 'Europe/Lisbon',
            'locale' => 'pt_PT',
            'date_format' => 'd/m/Y',
            'theme' => 'system',
            'notifications_enabled' => true,
            'preferences' => [
                'compact_sidebar' => false,
            ],
        ];
    }
}
