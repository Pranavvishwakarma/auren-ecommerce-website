<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Database\Factories\Concerns\GeneratesImageUrls;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    use GeneratesImageUrls;

    /**
     * @var array<int, array{
     *     category: string,
     *     name: string,
     *     short_description: string,
     *     description: string,
     *     price: float,
     *     compare_at_price?: float,
     *     stock: int,
     *     is_featured?: bool,
     *     is_new_arrival?: bool,
     *     is_best_seller?: bool,
     *     variant_attribute: string,
     *     variants: array<int, array{value: string, price?: float}>
     * }>
     */
    private array $products = [
        [
            'category' => 'technology',
            'name' => 'AUREN Nova X1 Laptop',
            'short_description' => 'A 14-inch ultrabook with a brilliant display and all-day battery life.',
            'description' => 'The AUREN Nova X1 pairs a lightweight aluminium chassis with a vivid 14-inch display and a 12-core processor, delivering serious performance for work and creative tasks alike. Fast-charge support returns you to full in under an hour.',
            'price' => 1299.00,
            'compare_at_price' => 1499.00,
            'stock' => 42,
            'is_featured' => true,
            'is_best_seller' => true,
            'variant_attribute' => 'Storage',
            'variants' => [
                ['value' => '256GB'],
                ['value' => '512GB', 'price' => 1449.00],
                ['value' => '1TB', 'price' => 1649.00],
            ],
        ],
        [
            'category' => 'technology',
            'name' => 'AUREN Pulse 4K Monitor',
            'short_description' => 'A colour-accurate 27-inch 4K display built for creators.',
            'description' => 'Factory-calibrated to 99% sRGB with a 60Hz panel and USB-C power delivery, the AUREN Pulse gives designers and editors the accuracy and clarity they need, hour after hour.',
            'price' => 549.00,
            'stock' => 30,
            'is_new_arrival' => true,
            'variant_attribute' => 'Size',
            'variants' => [
                ['value' => '27-inch'],
                ['value' => '32-inch', 'price' => 699.00],
            ],
        ],
        [
            'category' => 'technology',
            'name' => 'AUREN Vertex Mechanical Keyboard',
            'short_description' => 'Hot-swappable mechanical keyboard with per-key backlighting.',
            'description' => 'A compact 75% layout, gasket-mounted plate and hot-swappable switches make the AUREN Vertex endlessly configurable. Connect over USB-C, Bluetooth or 2.4GHz.',
            'price' => 149.00,
            'stock' => 75,
            'is_featured' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Midnight Black'],
                ['value' => 'Arctic White'],
                ['value' => 'Slate Grey'],
            ],
        ],
        [
            'category' => 'technology',
            'name' => 'AUREN Orbit Wireless Mouse',
            'short_description' => 'A precision wireless mouse with a sculpted, quiet click.',
            'description' => 'The AUREN Orbit tracks flawlessly on any surface with an 8000 DPI sensor and silent switches, while a single charge lasts up to 70 days.',
            'price' => 79.00,
            'stock' => 120,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Graphite'],
                ['value' => 'Porcelain'],
            ],
        ],
        [
            'category' => 'audio',
            'name' => 'AUREN Echo Studio Headphones',
            'short_description' => 'Reference over-ear headphones with adaptive noise cancelling.',
            'description' => 'Custom 40mm drivers and adaptive noise cancelling bring studio-grade clarity to everyday listening. Plush memory-foam earcups keep the AUREN Echo comfortable for hours.',
            'price' => 349.00,
            'compare_at_price' => 429.00,
            'stock' => 3,
            'is_featured' => true,
            'is_best_seller' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Midnight Black'],
                ['value' => 'Sand Beige'],
            ],
        ],
        [
            'category' => 'audio',
            'name' => 'AUREN Drift Wireless Earbuds',
            'short_description' => 'Compact earbuds with spatial audio and wireless charging.',
            'description' => 'The AUREN Drift deliver rich, balanced sound in a case small enough to disappear into a pocket. Active noise cancelling and a transparency mode keep you in control.',
            'price' => 159.00,
            'stock' => 88,
            'is_new_arrival' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'White'],
                ['value' => 'Black'],
                ['value' => 'Sage'],
            ],
        ],
        [
            'category' => 'audio',
            'name' => 'AUREN Resonance Bluetooth Speaker',
            'short_description' => 'A room-filling portable speaker with 24-hour playback.',
            'description' => 'Dual passive radiators give the AUREN Resonance surprising depth for its size. It is IPX7 water-resistant and pairs with a second unit for true stereo.',
            'price' => 199.00,
            'compare_at_price' => 249.00,
            'stock' => 40,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Charcoal'],
                ['value' => 'Stone'],
            ],
        ],
        [
            'category' => 'audio',
            'name' => 'AUREN Cadence Soundbar',
            'short_description' => 'A slim soundbar with virtual surround and a wireless subwoofer.',
            'description' => 'The AUREN Cadence turns any living room into a cinema with Dolby-compatible virtual surround, a wireless subwoofer and a clean, low-profile design that fits under any television.',
            'price' => 279.00,
            'stock' => 25,
            'variant_attribute' => 'Size',
            'variants' => [
                ['value' => '2.1 Channel'],
                ['value' => '3.1 Channel', 'price' => 349.00],
            ],
        ],
        [
            'category' => 'smart-home',
            'name' => 'AUREN Halo Smart Bulb Set',
            'short_description' => 'Four colour-tunable smart bulbs with app and voice control.',
            'description' => 'Set the mood with millions of colours and warm-to-cool whites. The AUREN Halo bulbs install in any standard socket and schedule themselves around your routine.',
            'price' => 59.00,
            'stock' => 200,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Warm White'],
                ['value' => 'Full Colour'],
            ],
        ],
        [
            'category' => 'smart-home',
            'name' => 'AUREN Sentinel Security Camera',
            'short_description' => 'A 2K outdoor camera with night vision and on-device detection.',
            'description' => 'The AUREN Sentinel keeps watch day and night with crisp 2K video, colour night vision and on-device person detection that alerts you only when it matters.',
            'price' => 129.00,
            'stock' => 60,
            'is_best_seller' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'White'],
                ['value' => 'Black'],
            ],
        ],
        [
            'category' => 'smart-home',
            'name' => 'AUREN Aura Smart Thermostat',
            'short_description' => 'A learning thermostat that trims your energy bill.',
            'description' => 'The AUREN Aura learns your schedule and adapts to save energy without sacrificing comfort. A bright, simple display and full app control make it effortless.',
            'price' => 189.00,
            'stock' => 35,
            'is_new_arrival' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'White'],
                ['value' => 'Graphite'],
            ],
        ],
        [
            'category' => 'smart-home',
            'name' => 'AUREN Breeze Air Purifier',
            'short_description' => 'A whisper-quiet purifier for rooms up to 60 square metres.',
            'description' => 'A three-stage HEPA filtration system captures dust, pollen and odours, while the AUREN Breeze runs at just 22dB on its night setting. Real-time air quality is shown on the front display.',
            'price' => 229.00,
            'compare_at_price' => 279.00,
            'stock' => 0,
            'is_featured' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Porcelain'],
                ['value' => 'Slate'],
            ],
        ],
        [
            'category' => 'accessories',
            'name' => 'AUREN Glide Leather Sleeve',
            'short_description' => 'A full-grain leather sleeve that protects your laptop in style.',
            'description' => 'Cut from vegetable-tanned full-grain leather and lined with soft microfibre, the AUREN Glide ages beautifully and keeps your device scratch-free.',
            'price' => 89.00,
            'stock' => 55,
            'variant_attribute' => 'Size',
            'variants' => [
                ['value' => '13-inch'],
                ['value' => '14-inch'],
                ['value' => '16-inch'],
            ],
        ],
        [
            'category' => 'accessories',
            'name' => 'AUREN Anchor USB-C Hub',
            'short_description' => 'An eight-in-one hub that turns one port into a workstation.',
            'description' => 'Add HDMI 4K, gigabit ethernet, SD readers, USB-A and 100W pass-through charging with the pocket-sized AUREN Anchor. A machined aluminium shell keeps it cool and durable.',
            'price' => 69.00,
            'stock' => 140,
            'is_best_seller' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Space Grey'],
                ['value' => 'Silver'],
            ],
        ],
        [
            'category' => 'accessories',
            'name' => 'AUREN Trail Insulated Bottle',
            'short_description' => 'A double-walled bottle that keeps drinks cold for 24 hours.',
            'description' => 'Vacuum-insulated stainless steel keeps drinks cold for 24 hours or hot for 12. The AUREN Trail is leak-proof, condensation-free and built for the commute or the trail.',
            'price' => 39.00,
            'stock' => 220,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Matte Black'],
                ['value' => 'Alpine White'],
                ['value' => 'Forest Green'],
            ],
        ],
        [
            'category' => 'accessories',
            'name' => 'AUREN Meridian Travel Backpack',
            'short_description' => 'A 22-litre backpack with a dedicated laptop compartment.',
            'description' => 'The AUREN Meridian balances clean lines with serious organisation, including a padded 16-inch laptop sleeve, water-resistant fabric and a luggage pass-through for travel days.',
            'price' => 159.00,
            'compare_at_price' => 199.00,
            'stock' => 48,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Charcoal'],
                ['value' => 'Sand'],
            ],
        ],
        [
            'category' => 'lifestyle',
            'name' => 'AUREN Serene Desk Lamp',
            'short_description' => 'A dimmable LED desk lamp with wireless charging.',
            'description' => 'The AUREN Serene casts flicker-free, eye-friendly light across a wide area, and its integrated pad charges your phone as you work. Touch controls make brightness effortless.',
            'price' => 119.00,
            'stock' => 65,
            'is_new_arrival' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Oak'],
                ['value' => 'Matte White'],
            ],
        ],
        [
            'category' => 'lifestyle',
            'name' => 'AUREN Ember Ceramic Mug Set',
            'short_description' => 'A set of four handmade stoneware mugs.',
            'description' => 'Thrown in small batches and finished in a reactive glaze, the AUREN Ember mugs are dishwasher and microwave safe, with a generous 350ml capacity for the perfect morning coffee.',
            'price' => 45.00,
            'stock' => 180,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Clay'],
                ['value' => 'Smoke'],
            ],
        ],
        [
            'category' => 'lifestyle',
            'name' => 'AUREN Lumen Aroma Diffuser',
            'short_description' => 'A ceramic diffuser with a warm ambient glow.',
            'description' => 'The AUREN Lumen runs silently for up to ten hours, releasing a fine mist of fragrance while its hand-glazed ceramic shell emits a soft, calming light.',
            'price' => 55.00,
            'stock' => 95,
            'is_featured' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Linen'],
                ['value' => 'Terracotta'],
            ],
        ],
        [
            'category' => 'lifestyle',
            'name' => 'AUREN Horizon Yoga Mat',
            'short_description' => 'A cushioned, non-slip mat for practice anywhere.',
            'description' => 'A natural rubber base and a grippy polyurethane top keep the AUREN Horizon mat stable through the sweatiest sessions, with an alignment line to refine your form.',
            'price' => 79.00,
            'stock' => 110,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Deep Teal'],
                ['value' => 'Charcoal'],
            ],
        ],
        [
            'category' => 'wearables',
            'name' => 'AUREN Vital Smartwatch',
            'short_description' => 'A health-focused smartwatch with a week-long battery.',
            'description' => 'Track heart rate, blood oxygen, sleep and more on a bright always-on display. The AUREN Vital lasts up to seven days between charges and pairs with both iOS and Android.',
            'price' => 299.00,
            'compare_at_price' => 349.00,
            'stock' => 50,
            'is_featured' => true,
            'is_best_seller' => true,
            'variant_attribute' => 'Size',
            'variants' => [
                ['value' => '41mm'],
                ['value' => '45mm', 'price' => 329.00],
            ],
        ],
        [
            'category' => 'wearables',
            'name' => 'AUREN Stride Fitness Tracker',
            'short_description' => 'A slim tracker that keeps your goals on your wrist.',
            'description' => 'The AUREN Stride counts steps, monitors your sleep and reminds you to move, all from a featherweight band that runs for up to ten days on a charge.',
            'price' => 129.00,
            'stock' => 85,
            'is_new_arrival' => true,
            'variant_attribute' => 'Color',
            'variants' => [
                ['value' => 'Midnight'],
                ['value' => 'Blush'],
                ['value' => 'Moss'],
            ],
        ],
        [
            'category' => 'wearables',
            'name' => 'AUREN Flow Smart Ring',
            'short_description' => 'A discreet titanium ring that tracks recovery and sleep.',
            'description' => 'Engineered from aerospace-grade titanium, the AUREN Flow measures sleep, readiness and strain without a screen, syncing quietly to your phone each morning.',
            'price' => 249.00,
            'stock' => 0,
            'is_new_arrival' => true,
            'variant_attribute' => 'Size',
            'variants' => [
                ['value' => 'Size 7'],
                ['value' => 'Size 9'],
                ['value' => 'Size 11'],
            ],
        ],
        [
            'category' => 'wearables',
            'name' => 'AUREN Peak Running Band',
            'short_description' => 'A GPS running band with pace and route tracking.',
            'description' => 'Built-in GPS, a sweat-resistant band and pace coaching make the AUREN Peak the perfect training partner, with a two-week battery for the days between runs.',
            'price' => 99.00,
            'stock' => 130,
            'variant_attribute' => 'Size',
            'variants' => [
                ['value' => 'Small/Medium'],
                ['value' => 'Large/X-Large'],
            ],
        ],
    ];

    public function run(): void
    {
        foreach ($this->products as $index => $data) {
            $category = Category::where('slug', $data['category'])->firstOrFail();
            $position = $index + 1;
            $slug = Str::slug($data['name']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'sku' => $this->productSku($data['name'], $position),
                    'short_description' => $data['short_description'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'compare_at_price' => $data['compare_at_price'] ?? null,
                    'currency' => 'USD',
                    'stock' => $data['stock'],
                    'low_stock_threshold' => 5,
                    'is_active' => true,
                    'is_featured' => $data['is_featured'] ?? false,
                    'is_new_arrival' => $data['is_new_arrival'] ?? false,
                    'is_best_seller' => $data['is_best_seller'] ?? false,
                    'meta_title' => $data['name'].' | AUREN',
                    'meta_description' => $data['short_description'],
                    'published_at' => now()->subDays($position * 5),
                ],
            );

            if ($product->images()->count() === 0) {
                $product->images()->createMany($this->imagesFor($data['name'], $slug));
            }

            if ($product->variants()->count() === 0) {
                $this->createVariants($product, $data);
            }
        }

        $this->command->info('Seeded '.count($this->products).' products with images and variants.');
    }

    /**
     * Build the gallery images for a product, with exactly one primary image.
     *
     * Images resolve to bundled files under public/demo once
     * `php artisan demo:images` has been run, and fall back to the remote
     * on-demand URL otherwise.
     *
     * @return array<int, array<string, mixed>>
     */
    private function imagesFor(string $name, string $slug): array
    {
        $primary = 'studio product photo of '.$name.', soft grey seamless background, diffused light, high detail';
        $detail = 'close-up detail of '.$name.', soft studio light, macro product photography';
        $lifestyle = 'lifestyle photo of '.$name.' on a clean surface, natural soft light, editorial styling';

        return [
            ['path' => $this->demoImage($primary, 'demo/products/'.$slug.'-1.jpg'), 'alt' => $name, 'position' => 0, 'is_primary' => true],
            ['path' => $this->demoImage($detail, 'demo/products/'.$slug.'-2.jpg'), 'alt' => $name.' detail', 'position' => 1, 'is_primary' => false],
            ['path' => $this->demoImage($lifestyle, 'demo/products/'.$slug.'-3.jpg'), 'alt' => $name.' lifestyle', 'position' => 2, 'is_primary' => false],
        ];
    }

    /**
     * Create the variants for a product.
     *
     * @param  array{stock: int, variant_attribute: string, variants: array<int, array{value: string, price?: float}>}  $data
     */
    private function createVariants(Product $product, array $data): void
    {
        foreach ($data['variants'] as $position => $variant) {
            $variantStock = $data['stock'] === 0 ? 0 : fake()->numberBetween(3, 40);

            $product->variants()->create([
                'attribute' => $data['variant_attribute'],
                'value' => $variant['value'],
                'sku' => $this->variantSku($product->sku, $variant['value'], $position),
                'price' => $variant['price'] ?? null,
                'stock' => $variantStock,
                'position' => $position,
                'is_active' => true,
            ]);
        }
    }

    private function productSku(string $name, int $position): string
    {
        $prefix = strtoupper(Str::substr(Str::slug($name, ''), 0, 8));

        return 'AUR-'.$prefix.'-'.str_pad((string) $position, 3, '0', STR_PAD_LEFT);
    }

    private function variantSku(string $productSku, string $value, int $position): string
    {
        $suffix = strtoupper(Str::substr(Str::slug($value, ''), 0, 8));

        return $productSku.'-'.$suffix.'-'.($position + 1);
    }
}
