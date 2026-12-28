<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    private array $titles = [
        'Exceeded my expectations',
        'Beautifully made',
        'Worth every penny',
        'A daily favourite',
        'Impressive quality',
        'Exactly as described',
        'Great value',
        'Would buy again',
        'Stylish and functional',
        'Solid purchase',
    ];

    /**
     * @var array<int, string>
     */
    private array $bodies = [
        'The build quality feels genuinely premium and it has quickly become part of my routine. Shipping was quick and the packaging was lovely.',
        'I was hesitant at first but this has completely won me over. It looks great and performs even better than I hoped.',
        'Beautiful design and thoughtful details. It fits perfectly with the rest of my setup and arrived sooner than expected.',
        'Does everything I need without any fuss. The materials feel durable and it has held up well with daily use.',
        'A really considered product. It feels like a lot of care went into the design and it shows in everyday use.',
        'Great value for the price. I have recommended it to friends and would happily order from AUREN again.',
        'Understated and elegant, exactly the aesthetic I wanted. It works flawlessly and looks fantastic on my desk.',
        'Arrived well packaged and ready to use straight away. The quality is noticeably better than similar products I have tried.',
    ];

    public function run(): void
    {
        $products = Product::all();
        $customers = User::where('role', UserRole::Customer)->get();
        $orders = Order::whereNotNull('user_id')->get();

        if ($products->isEmpty() || $customers->isEmpty()) {
            $this->command->warn('Products or customers missing; skipping review seeding.');

            return;
        }

        $total = 36;

        for ($i = 0; $i < $total; $i++) {
            $product = $products->random();
            $user = $customers->random();
            $order = $orders->where('user_id', $user->id)->first()
                ?? ($orders->isNotEmpty() ? $orders->random() : null);

            Review::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'order_id' => fake()->boolean(50) && $order !== null ? $order->id : null,
                'rating' => fake()->randomElement([3, 4, 5, 5, 5, 4, 2, 5, 4, 1]),
                'title' => fake()->randomElement($this->titles),
                'body' => fake()->randomElement($this->bodies),
                'is_approved' => fake()->boolean(85),
            ]);
        }

        $this->recalculateProductRatings();

        $this->command->info("Seeded {$total} reviews and recomputed product ratings.");
    }

    /**
     * Recompute the approved-review rating aggregate for every product.
     */
    private function recalculateProductRatings(): void
    {
        foreach (Product::all() as $product) {
            $count = $product->approvedReviews()->count();
            $average = $count > 0 ? round((float) $product->approvedReviews()->avg('rating'), 2) : 0.0;

            $product->update([
                'rating_avg' => $average,
                'rating_count' => $count,
            ]);
        }
    }
}
