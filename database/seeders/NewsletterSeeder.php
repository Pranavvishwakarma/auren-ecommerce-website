<?php

namespace Database\Seeders;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Seeder;

class NewsletterSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            NewsletterSubscriber::firstOrCreate(
                ['email' => "subscriber{$i}@example.com"],
                [
                    'name' => fake()->name(),
                    'is_subscribed' => true,
                    'token' => bin2hex(random_bytes(20)),
                    'subscribed_at' => fake()->dateTimeBetween('-1 year', 'now'),
                ],
            );
        }

        $this->command->info('Seeded 12 newsletter subscribers.');
    }
}
