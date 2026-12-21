<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('timezone')->default('Europe/Lisbon');
            $table->string('locale')->default('pt_PT');
            $table->string('date_format')->default('d/m/Y');
            $table->string('theme')->default('system');
            $table->boolean('notifications_enabled')->default(true);
            $table->json('preferences')->nullable();
            $table->timestamps();

            $table->unique('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
    }
};
