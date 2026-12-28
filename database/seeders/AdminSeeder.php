<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@auren.test'],
            [
                'name' => 'AUREN Admin',
                'phone' => '+1-555-000-0142',
                'password' => 'password',
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );

        $this->command->info('--------------------------------------------------');
        $this->command->info('DEMO ADMIN CREDENTIALS (demo-only, do not use in production)');
        $this->command->info('  Email:    admin@auren.test');
        $this->command->info('  Password: password');
        $this->command->info('--------------------------------------------------');
    }
}
