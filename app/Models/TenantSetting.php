<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TenantSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $timezone
 * @property string $locale
 * @property string $date_format
 * @property string $theme
 * @property string|null $logo_path
 * @property string $primary_color
 * @property string $secondary_color
 * @property bool $notifications_enabled
 * @property array<string, mixed>|null $preferences
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'tenant_id',
    'timezone',
    'locale',
    'date_format',
    'theme',
    'logo_path',
    'primary_color',
    'secondary_color',
    'notifications_enabled',
    'preferences',
])]
class TenantSetting extends Model
{
    /** @use HasFactory<TenantSettingFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notifications_enabled' => 'boolean',
            'preferences' => 'array',
        ];
    }
}
