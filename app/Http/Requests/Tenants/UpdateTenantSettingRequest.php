<?php

namespace App\Http\Requests\Tenants;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $activeTenant = app(TenantContext::class)->get();

        if (! $user instanceof User || ! $activeTenant instanceof Tenant) {
            return false;
        }

        return $user->can('manageSettings', $activeTenant);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'timezone' => ['required', 'string', 'timezone:all'],
            'locale' => ['required', 'string', Rule::in(['pt_PT', 'en', 'es', 'fr'])],
            'date_format' => ['required', 'string', Rule::in(['d/m/Y', 'Y-m-d', 'm/d/Y'])],
            'theme' => ['required', 'string', Rule::in(['system', 'light', 'dark'])],
            'notifications_enabled' => ['required', 'boolean'],
            'preferences' => ['nullable', 'array'],
            'preferences.compact_sidebar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'timezone.required' => 'O fuso horário é obrigatório.',
            'timezone.timezone' => 'O fuso horário indicado não é válido.',
            'locale.required' => 'O idioma predefinido é obrigatório.',
            'locale.in' => 'O idioma selecionado é inválido.',
            'date_format.required' => 'O formato de data é obrigatório.',
            'date_format.in' => 'O formato de data selecionado é inválido.',
            'theme.required' => 'O tema visual é obrigatório.',
            'theme.in' => 'O tema visual selecionado é inválido.',
            'notifications_enabled.required' => 'O estado de notificações é obrigatório.',
            'notifications_enabled.boolean' => 'O valor das notificações deve ser verdadeiro ou falso.',
        ];
    }
}
