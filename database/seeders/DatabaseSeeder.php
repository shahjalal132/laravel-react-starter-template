<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed roles and permissions
        $this->call(RolePermissionSeeder::class);

        $email = env('SEED_ADMIN_EMAIL', 'admin@mail.com');
        $admin = User::where('email', $email)->first();

        if (! $admin) {
            $admin = User::factory()->create([
                'name' => 'Admin',
                'email' => $email,
                'password' => Hash::make($this->adminPassword()),
            ]);
        }

        $admin->assignRole(User::ADMIN_ROLE);
    }

    /**
     * Local, testing and staging keep the well-known demo password so the
     * team can log in. Any other environment (production) uses
     * SEED_ADMIN_PASSWORD, or a random password printed once.
     */
    private function adminPassword(): string
    {
        $password = env('SEED_ADMIN_PASSWORD');

        if (filled($password)) {
            return $password;
        }

        if (app()->environment(['local', 'testing', 'staging'])) {
            return '12345678';
        }

        $password = Str::password(20);
        $this->command?->warn("Generated admin password (shown once, store it now): {$password}");

        return $password;
    }
}
