<?php

namespace App\Http\Requests\Tenants;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $this->user()?->can('create', Tenant::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'slug' => ['nullable', 'string', 'min:2', 'max:255', 'alpha_dash', Rule::unique('tenants', 'slug')],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'locale' => ['nullable', 'string', Rule::in(['pt_PT', 'en', 'es', 'fr'])],
            'date_format' => ['nullable', 'string', Rule::in(['d/m/Y', 'Y-m-d', 'm/d/Y'])],
            'theme' => ['nullable', 'string', Rule::in(['system', 'light', 'dark'])],
            'notifications_enabled' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome do tenant é obrigatório.',
            'name.min' => 'O nome do tenant deve ter pelo menos 2 caracteres.',
            'name.max' => 'O nome do tenant não pode ter mais de 255 caracteres.',
            'slug.alpha_dash' => 'O slug deve conter apenas letras, números, traços e sublinhados.',
            'slug.unique' => 'Este identificador de tenant já se encontra em utilização.',
            'timezone.timezone' => 'O fuso horário selecionado é inválido.',
            'locale.in' => 'O idioma selecionado é inválido.',
            'date_format.in' => 'O formato de data selecionado é inválido.',
            'theme.in' => 'O tema selecionado é inválido.',
        ];
    }
}
