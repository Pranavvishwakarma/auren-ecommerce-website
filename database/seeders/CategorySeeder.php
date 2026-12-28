<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Factories\Concerns\GeneratesImageUrls;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use GeneratesImageUrls;

    /**
     * @var array<int, array{name: string, slug: string, description: string, prompt: string, position: int}>
     */
    private array $categories = [
        [
            'name' => 'Technology',
            'slug' => 'technology',
            'description' => 'Powerful everyday computing, displays and peripherals engineered for the modern desk.',
            'prompt' => 'modern minimalist tech desk, sleek laptop and monitor, soft studio light, editorial banner',
            'position' => 1,
        ],
        [
            'name' => 'Audio',
            'slug' => 'audio',
            'description' => 'Immersive sound for the home and on the move, from reference headphones to room-filling speakers.',
            'prompt' => 'premium headphones and speaker on a matte surface, warm soft studio light, editorial banner',
            'position' => 2,
        ],
        [
            'name' => 'Smart Home',
            'slug' => 'smart-home',
            'description' => 'Connected essentials that bring comfort, security and calm to every room.',
            'prompt' => 'minimalist smart home interior, ambient lighting, connected devices, soft light, banner',
            'position' => 3,
        ],
        [
            'name' => 'Accessories',
            'slug' => 'accessories',
            'description' => 'Considered accessories that carry, organise and complete your everyday setup.',
            'prompt' => 'flat lay of premium everyday accessories, leather sleeve, bottle, backpack, soft light',
            'position' => 4,
        ],
        [
            'name' => 'Lifestyle',
            'slug' => 'lifestyle',
            'description' => 'Objects and rituals for a calmer, more intentional home.',
            'prompt' => 'calm minimalist home objects, candle, mug and desk lamp, warm natural light, banner',
            'position' => 5,
        ],
        [
            'name' => 'Wearables',
            'slug' => 'wearables',
            'description' => 'Smartwatches, trackers and rings that keep pace with your day.',
            'prompt' => 'premium smartwatch on a neutral background, brushed metal detail, clean studio light',
            'position' => 6,
        ],
    ];

    public function run(): void
    {
        foreach ($this->categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'parent_id' => null,
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'image' => $this->demoImage($category['prompt'], 'demo/categories/'.$category['slug'].'.jpg'),
                    'position' => $category['position'],
                    'is_active' => true,
                ],
            );
        }

        $this->command->info('Seeded '.count($this->categories).' categories.');
    }
}
