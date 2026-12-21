<?php

namespace App\Http\Requests\Onboarding;

use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InviteOnboardingMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $tenant = app(TenantContext::class)->get();

        if (! $user instanceof User || ! $tenant instanceof Tenant) {
            return false;
        }

        return $tenant->isOwnedBy($user) || $user->hasTenantPermission($tenant, TenantPermission::MembersManage);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::in([
                TenantRole::Admin->value,
                TenantRole::Member->value,
                TenantRole::Viewer->value,
            ])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::enum(TenantPermission::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $roleValue = $this->input('role');

            if (! is_string($roleValue)) {
                return;
            }

            $role = TenantRole::tryFrom($roleValue);
            $permissions = $this->input('permissions');

            if ($role instanceof TenantRole && is_array($permissions)) {
                foreach ($permissions as $permissionValue) {
                    if (! is_string($permissionValue)) {
                        continue;
                    }

                    $permission = TenantPermission::tryFrom($permissionValue);

                    if ($permission instanceof TenantPermission && ! $role->allowsPermission($permission)) {
                        $validator->errors()->add(
                            'permissions',
                            "A permissão '{$permission->label()}' ultrapassa o limite permitido para o papel '{$role->label()}'.",
                        );
                    }
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome do membro é obrigatório.',
            'name.min' => 'O nome deve ter pelo menos 2 caracteres.',
            'name.max' => 'O nome não pode exceder 255 caracteres.',
            'email.required' => 'O endereço de email é obrigatório.',
            'email.email' => 'Indique um endereço de email válido.',
            'email.max' => 'O email não pode exceder 255 caracteres.',
            'role.required' => 'A função do membro é obrigatória.',
            'role.in' => 'A função selecionada é inválida para convite.',
            'permissions.array' => 'O formato das permissões deve ser uma lista.',
        ];
    }
}
