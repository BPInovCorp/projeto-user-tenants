<?php

namespace App\Http\Requests\Onboarding;

use App\Enums\ChecklistKey;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteOnboardingItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $tenant = app(TenantContext::class)->get();

        if (! $user instanceof User || ! $tenant instanceof Tenant) {
            return false;
        }

        return $user->canAccessTenant($tenant);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', Rule::enum(ChecklistKey::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'key.required' => 'A chave da etapa é obrigatória.',
            'key.enum' => 'A etapa indicada não pertence ao catálogo de configuração.',
        ];
    }
}
