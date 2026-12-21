<?php

namespace App\Models;

use App\Enums\ChecklistKey;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TenantChecklistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property ChecklistKey $key
 * @property string $title
 * @property string|null $description
 * @property string|null $action_url
 * @property bool $is_completed
 * @property Carbon|null $completed_at
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'tenant_id',
    'key',
    'title',
    'description',
    'action_url',
    'is_completed',
    'completed_at',
    'sort_order',
])]
class TenantChecklistItem extends Model
{
    /** @use HasFactory<TenantChecklistItemFactory> */
    use BelongsToTenant, HasFactory;

    public function markAsCompleted(): void
    {
        if ($this->is_completed) {
            return;
        }

        $this->forceFill([
            'is_completed' => true,
            'completed_at' => now(),
        ])->save();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => ChecklistKey::class,
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }
}
