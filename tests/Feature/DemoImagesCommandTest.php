<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoImagesCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    /**
     * @var array<int, string>
     */
    private array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->token = 'demo-'.Str::lower(Str::random(10));
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            File::delete(public_path($file));
        }

        parent::tearDown();
    }

    public function test_it_downloads_demo_images_and_rewires_records_to_local_paths(): void
    {
        Http::fake([
            'coresg-normal.trae.ai/*' => Http::response('fake-image-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $categorySlug = $this->token.'-category';
        $productSlug = $this->token.'-product';
        $bannerTitle = 'Demo Images '.$this->token;

        $this->createdFiles = [
            'demo/categories/'.$categorySlug.'.jpg',
            'demo/products/'.$productSlug.'-1.jpg',
            'demo/products/'.$productSlug.'-2.jpg',
            'demo/products/'.$productSlug.'-3.jpg',
            'demo/banners/'.Str::slug($bannerTitle).'.jpg',
        ];

        $category = Category::factory()->create([
            'slug' => $categorySlug,
            'image' => $this->remoteUrl('category prompt'),
        ]);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => $productSlug,
        ]);

        foreach ([0, 1, 2] as $position) {
            $product->images()->create([
                'path' => $this->remoteUrl('product prompt '.$position),
                'alt' => 'alt '.$position,
                'position' => $position,
                'is_primary' => $position === 0,
            ]);
        }

        $banner = Banner::factory()->create([
            'title' => $bannerTitle,
            'image' => $this->remoteUrl('banner prompt', 'landscape_16_9'),
        ]);

        $this->artisan('demo:images')->assertSuccessful();

        foreach ($this->createdFiles as $file) {
            $this->assertFileExists(public_path($file));
        }

        $this->assertSame('/demo/categories/'.$categorySlug.'.jpg', $category->fresh()->image);
        $this->assertSame('/demo/banners/'.Str::slug($bannerTitle).'.jpg', $banner->fresh()->image);
        $this->assertSame(
            '/demo/products/'.$productSlug.'-1.jpg',
            $product->images()->where('position', 0)->value('path'),
        );

        Http::assertSentCount(5);
    }

    public function test_it_rewires_records_when_the_local_image_already_exists(): void
    {
        Http::fake();

        $categorySlug = $this->token.'-category';
        $relative = 'demo/categories/'.$categorySlug.'.jpg';
        $this->createdFiles = [$relative];

        File::ensureDirectoryExists(public_path('demo/categories'));
        File::put(public_path($relative), 'existing-bytes');

        $category = Category::factory()->create([
            'slug' => $categorySlug,
            'image' => $this->remoteUrl('category prompt'),
        ]);

        $this->artisan('demo:images')->assertSuccessful();

        $this->assertFileExists(public_path($relative));
        $this->assertSame('/'.$relative, $category->fresh()->image);
        Http::assertNothingSent();
    }

    private function remoteUrl(string $prompt, string $size = 'square_hd'): string
    {
        return 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt='
            .rawurlencode($prompt)
            .'&image_size='.$size;
    }
}
