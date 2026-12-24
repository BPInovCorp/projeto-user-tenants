<?php

namespace App\Http\Requests\Subscriptions;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DowngradeSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $tenant = app(TenantContext::class)->get();

        if (! $user instanceof User || ! $tenant instanceof Tenant) {
            return false;
        }

        return $tenant->isOwnedBy($user);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $planId = $this->input('plan_id');

            if (! is_numeric($planId)) {
                return;
            }

            $plan = Plan::query()->find((int) $planId);

            if (! $plan instanceof Plan || ! $plan->is_active) {
                $validator->errors()->add('plan_id', 'O plano selecionado não se encontra disponível.');

                return;
            }

            $tenant = app(TenantContext::class)->get();
            $subscription = $tenant?->subscription;

            if ($subscription !== null && $subscription->isCanceled()) {
                $validator->errors()->add('plan_id', 'A subscrição encontra-se cancelada. Esta ação não é reversível.');

                return;
            }

            $currentPlan = $subscription?->plan;

            if ($currentPlan instanceof Plan && $currentPlan->id === $plan->id) {
                $validator->errors()->add('plan_id', 'A sua organização já se encontra no plano selecionado.');

                return;
            }

            if ($currentPlan instanceof Plan && $plan->price_cents > $currentPlan->price_cents) {
                $validator->errors()->add('plan_id', 'Para mudar para um plano superior, utilize a opção de upgrade imediato.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plan_id.required' => 'A seleção de um plano é obrigatória.',
            'plan_id.exists' => 'O plano selecionado não existe.',
        ];
    }
}
