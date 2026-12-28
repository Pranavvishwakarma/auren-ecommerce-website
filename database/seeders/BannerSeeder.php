<?php

namespace Database\Seeders;

use App\Models\Banner;
use Database\Factories\Concerns\GeneratesImageUrls;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BannerSeeder extends Seeder
{
    use GeneratesImageUrls;

    /**
     * @var array<int, array{title: string, subtitle: string, prompt: string, link_url: string, cta_label: string, placement: string, position: int}>
     */
    private array $banners = [
        [
            'title' => 'The New Standard',
            'subtitle' => 'Discover the AUREN collection of technology and lifestyle essentials.',
            'prompt' => 'wide hero banner of premium minimalist tech products, neutral gradient, soft studio light, space for text',
            'link_url' => '/shop',
            'cta_label' => 'Shop the collection',
            'placement' => 'home_hero',
            'position' => 1,
        ],
        [
            'title' => 'Sound, Refined',
            'subtitle' => 'Reference-grade audio designed to disappear into your day.',
            'prompt' => 'wide hero banner of premium over-ear headphones on a dark matte backdrop, moody light, space for text',
            'link_url' => '/category/audio',
            'cta_label' => 'Explore audio',
            'placement' => 'home_hero',
            'position' => 2,
        ],
        [
            'title' => 'Autumn Edit',
            'subtitle' => 'Up to 30% off selected essentials for a considered home.',
            'prompt' => 'warm promo banner of minimalist home objects, golden light, muted palette, space for text',
            'link_url' => '/shop?sale=1',
            'cta_label' => 'Shop the sale',
            'placement' => 'home_promo',
            'position' => 1,
        ],
        [
            'title' => 'Free Priority Shipping',
            'subtitle' => 'Complimentary express delivery on every order over $150.',
            'prompt' => 'clean promo banner of a neatly packed premium parcel on light grey background, soft light',
            'link_url' => '/shipping',
            'cta_label' => 'Learn more',
            'placement' => 'home_promo',
            'position' => 2,
        ],
    ];

    public function run(): void
    {
        foreach ($this->banners as $banner) {
            Banner::updateOrCreate(
                ['title' => $banner['title']],
                [
                    'subtitle' => $banner['subtitle'],
                    'image' => $this->demoImage($banner['prompt'], 'demo/banners/'.Str::slug($banner['title']).'.jpg', 'landscape_16_9'),
                    'link_url' => $banner['link_url'],
                    'cta_label' => $banner['cta_label'],
                    'placement' => $banner['placement'],
                    'position' => $banner['position'],
                    'is_active' => true,
                    'starts_at' => null,
                    'ends_at' => null,
                ],
            );
        }

        $this->command->info('Seeded '.count($this->banners).' banners.');
    }
}
