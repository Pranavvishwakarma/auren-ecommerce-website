<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    private array $cities = ['San Francisco', 'New York', 'Austin', 'Seattle', 'Chicago', 'Miami', 'Boston'];

    public function run(): void
    {
        $count = 0;

        for ($i = 1; $i <= 10; $i++) {
            $user = User::firstOrCreate(
                ['email' => "customer{$i}@auren.test"],
                [
                    'name' => fake()->name(),
                    'phone' => fake()->numerify('+1-###-###-####'),
                    'password' => 'password',
                    'role' => UserRole::Customer,
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ],
            );

            if ($user->addresses()->count() === 0) {
                Address::factory()->defaultShipping()->create([
                    'user_id' => $user->id,
                    'label' => 'Home',
                    'full_name' => $user->name,
                ]);

                Address::factory()->defaultBilling()->create([
                    'user_id' => $user->id,
                    'label' => 'Billing',
                    'full_name' => $user->name,
                ]);
            }

            $count++;
        }

        $this->command->info("Seeded {$count} customers with addresses.");
    }
}
