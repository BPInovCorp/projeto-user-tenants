<?php

namespace App\Http\Controllers\Tenants;

use App\Actions\Tenants\SwitchTenantAction;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantSwitchController extends Controller
{
    public function __construct(
        protected SwitchTenantAction $switchTenantAction,
    ) {}

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $this->switchTenantAction->execute($user, $tenant, $request->session());

        return back()->with('success', 'Contexto alterado com sucesso para '.$tenant->name.'.');
    }
}
