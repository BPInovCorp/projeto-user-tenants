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
            'primary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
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
            'primary_color.regex' => 'A cor principal deve ser um código hexadecimal válido (ex.: #10b981).',
            'secondary_color.regex' => 'A cor secundária deve ser um código hexadecimal válido (ex.: #0f172a).',
            'logo.image' => 'O ficheiro carregado tem de ser uma imagem válida.',
            'logo.mimes' => 'O logótipo deve estar no formato PNG, JPG, JPEG ou WebP.',
            'logo.max' => 'O logótipo não pode ultrapassar 2 MB.',
            'logo.dimensions' => 'As dimensões máximas permitidas para o logótipo são 2048x2048 píxeis.',
            'notifications_enabled.required' => 'O estado de notificações é obrigatório.',
            'notifications_enabled.boolean' => 'O valor das notificações deve ser verdadeiro ou falso.',
        ];
    }
}
