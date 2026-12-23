<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('pending_plan_id')->nullable()->after('plan_id')->constrained('plans')->restrictOnDelete();
            $table->timestamp('current_period_starts_at')->nullable()->after('starts_at');
            $table->timestamp('current_period_ends_at')->nullable()->after('current_period_starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropForeign(['pending_plan_id']);
            $table->dropColumn(['pending_plan_id', 'current_period_starts_at', 'current_period_ends_at']);
        });
    }
};
