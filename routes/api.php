<?php

use App\Http\Controllers\Api\Tenants\CurrentTenantApiController;
use App\Http\Controllers\Api\Tenants\TenantSettingApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'tenant.api'])->group(function (): void {
    Route::get('/tenant/current', [CurrentTenantApiController::class, 'show'])->name('api.tenant.current');
    Route::get('/tenant/settings', [TenantSettingApiController::class, 'show'])->name('api.tenant.settings.show');
    Route::put('/tenant/settings', [TenantSettingApiController::class, 'update'])->name('api.tenant.settings.update');
});
