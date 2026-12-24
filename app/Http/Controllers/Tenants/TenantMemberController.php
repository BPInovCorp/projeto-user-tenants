<?php

namespace App\Http\Controllers\Tenants;

use App\Actions\Onboarding\CompleteChecklistItemAction;
use App\Enums\ChecklistKey;
use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\StoreTenantMemberRequest;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TenantMemberController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected TenantQuotaService $quotaService,
        protected CompleteChecklistItemAction $completeChecklistItemAction,
    ) {}

    public function index(Request $request): InertiaResponse|RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        $user = $request->user();
        assert($user instanceof User);

        $memberships = TenantMembership::query()
            ->with('user:id,name,email')
            ->orderByDesc('is_active')
            ->get()
            ->map(static fn (TenantMembership $m): array => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'name' => $m->user?->name,
                'email' => $m->user?->email,
                'role' => $m->role->value,
                'role_label' => $m->role->label(),
                'permissions' => $m->effectivePermissions(),
                'is_active' => $m->is_active,
                'is_owner' => $tenant->owner_id === $m->user_id,
                'joined_at' => $m->joined_at?->toIso8601String(),
            ]);

        $usersCount = $this->quotaService->usersUsageCount($tenant);
        $maxUsers = $this->quotaService->maxUsers($tenant);
        $canAddUser = $this->quotaService->canAddUser($tenant);

        return Inertia::render('tenants/Members', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'members' => $memberships->values()->all(),
            'quota' => [
                'current_users' => $usersCount,
                'max_users' => $maxUsers,
                'is_unlimited' => $maxUsers === null,
                'can_add_user' => $canAddUser,
            ],
        ]);
    }

    public function store(StoreTenantMemberRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        Gate::authorize('add-tenant-member');

        $validated = $request->validated();

        $invitedUser = User::query()->firstOrCreate(
            ['email' => (string) $validated['email']],
            [
                'name' => (string) $validated['name'],
                'password' => Hash::make(Str::random(32)),
                'can_create_tenants' => false,
            ],
        );

        $role = TenantRole::from((string) $validated['role']);
        $permissions = isset($validated['permissions']) && is_array($validated['permissions'])
            ? array_values(array_filter($validated['permissions'], 'is_string'))
            : null;

        $this->tenantContext->runWith($tenant, static function () use ($tenant, $invitedUser, $role, $permissions): void {
            TenantMembership::query()->updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'user_id' => $invitedUser->id,
                ],
                [
                    'role' => $role,
                    'permissions' => $permissions,
                    'is_active' => true,
                    'joined_at' => now(),
                ],
            );
        });

        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::InviteFirstMember);

        return back()->with('success', 'Membro adicionado à organização com sucesso.');
    }
}
