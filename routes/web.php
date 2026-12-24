<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Onboarding\OnboardingChecklistController;
use App\Http\Controllers\Onboarding\OnboardingWizardController;
use App\Http\Controllers\Subscriptions\SubscriptionAuditLogController;
use App\Http\Controllers\Subscriptions\SubscriptionBillingController;
use App\Http\Controllers\Tenants\TenantController;
use App\Http\Controllers\Tenants\TenantMemberController;
use App\Http\Controllers\Tenants\TenantSettingController;
use App\Http\Controllers\Tenants\TenantSwitchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('tenants/{tenant}/switch', [TenantSwitchController::class, 'update'])->whereNumber('tenant')->name('tenants.switch');
    Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::post('tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::delete('tenants/{tenant}', [TenantController::class, 'destroy'])->whereNumber('tenant')->name('tenants.destroy');
    Route::redirect('tenants/onboarding', '/onboarding');
    Route::redirect('tenants/settings', '/tenant/settings');
    Route::redirect('tenants/members', '/tenant/members');
    Route::redirect('tenants/billing', '/billing');
    Route::get('tenant/settings', [TenantSettingController::class, 'edit'])->name('tenant.settings.edit');
    Route::put('tenant/settings', [TenantSettingController::class, 'update'])->name('tenant.settings.update');

    Route::get('tenant/members', [TenantMemberController::class, 'index'])->name('tenant.members.index');
    Route::post('tenant/members', [TenantMemberController::class, 'store'])->name('tenant.members.store');

    Route::get('onboarding', [OnboardingWizardController::class, 'show'])->name('onboarding.wizard.show');
    Route::put('onboarding/branding', [OnboardingWizardController::class, 'updateBranding'])->name('onboarding.branding.update');
    Route::post('onboarding/invite', [OnboardingWizardController::class, 'inviteMember'])->name('onboarding.member.invite');
    Route::post('onboarding/team/skip', [OnboardingWizardController::class, 'skipTeamStep'])->name('onboarding.team.skip');
    Route::get('onboarding/checklist', [OnboardingChecklistController::class, 'index'])->name('onboarding.checklist.index');
    Route::post('onboarding/checklist/complete', [OnboardingChecklistController::class, 'completeItem'])->name('onboarding.checklist.complete');

    Route::get('billing', [SubscriptionBillingController::class, 'index'])->name('subscription.billing.index');
    Route::post('billing/upgrade', [SubscriptionBillingController::class, 'upgrade'])->name('subscription.billing.upgrade');
    Route::post('billing/downgrade', [SubscriptionBillingController::class, 'downgrade'])->name('subscription.billing.downgrade');
    Route::post('billing/downgrade/immediate', [SubscriptionBillingController::class, 'downgradeImmediate'])->name('subscription.billing.downgrade.immediate');
    Route::post('billing/cancel', [SubscriptionBillingController::class, 'cancel'])->name('subscription.billing.cancel');
    Route::get('billing/audit-logs', [SubscriptionAuditLogController::class, 'index'])->name('subscription.audit-logs.index');
});

require __DIR__.'/settings.php';
