<?php

namespace Database\Seeders;

use App\Actions\Tenants\CreateTenantAction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'can_create_tenants' => true,
                'email_verified_at' => now(),
            ],
        );

        if (! $user->ownedTenants()->where('slug', 'empresa-demonstracao')->exists()) {
            app(CreateTenantAction::class)->execute($user, 'Empresa Demonstração', 'empresa-demonstracao');
        }
    }
}
