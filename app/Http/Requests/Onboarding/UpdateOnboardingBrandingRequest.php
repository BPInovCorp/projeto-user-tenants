<?php

namespace App\Http\Requests\Onboarding;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOnboardingBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $tenant = app(TenantContext::class)->get();

        if (! $user instanceof User || ! $tenant instanceof Tenant) {
            return false;
        }

        return $user->can('manageSettings', $tenant);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'primary_color' => ['required', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'secondary_color' => ['required', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'logo_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'primary_color.required' => 'A cor principal é obrigatória.',
            'primary_color.regex' => 'A cor principal deve ser um código hexadecimal válido (ex.: #10b981).',
            'secondary_color.required' => 'A cor secundária é obrigatória.',
            'secondary_color.regex' => 'A cor secundária deve ser um código hexadecimal válido (ex.: #0f172a).',
            'logo_path.max' => 'O caminho do logótipo não pode ter mais de 255 caracteres.',
        ];
    }
}
