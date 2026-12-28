<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use GdImage;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class DownloadDemoImages extends Command
{
    protected $signature = 'demo:images
                            {--force : Re-download images even when a local copy already exists}
                            {--placeholder : Render branded placeholder images locally instead of downloading}';

    protected $description = 'Download the seeded demo catalogue into public/demo so the storefront works offline';

    /**
     * @var array{min: array{int, int, int}, max: array{int, int, int}}
     */
    private array $gradient = [
        'min' => [16, 16, 18],
        'max' => [42, 43, 50],
    ];

    public function handle(): int
    {
        $targets = array_merge(
            $this->productTargets(),
            $this->categoryTargets(),
            $this->bannerTargets(),
        );

        if ($targets === []) {
            $this->components->warn('No demo images found. Run `php artisan migrate --seed` first.');

            return self::SUCCESS;
        }

        $downloaded = 0;
        $placeholders = 0;
        $skipped = 0;
        $failed = 0;

        $bar = $this->output->createProgressBar(count($targets));
        $bar->start();

        foreach ($targets as $target) {
            $destination = public_path($target['path']);
            $localPath = '/'.$target['path'];

            if (! $this->option('force') && is_file($destination)) {
                if ($target['model']->getAttribute($target['attribute']) !== $localPath) {
                    $target['model']->update([$target['attribute'] => $localPath]);
                }

                $skipped++;
                $bar->advance();

                continue;
            }

            $source = 'download';
            $saved = false;

            if (! $this->option('placeholder') && $target['url'] !== null) {
                $saved = $this->download($target['url'], $destination);
            }

            if (! $saved) {
                $source = 'placeholder';
                $saved = $this->renderPlaceholder(
                    $destination,
                    $target['label'],
                    $target['width'],
                    $target['height'],
                );
            }

            if ($saved) {
                $target['model']->update([$target['attribute'] => $localPath]);

                if ($source === 'download') {
                    $downloaded++;
                } else {
                    $placeholders++;
                }
            } else {
                $this->newLine();
                $this->components->error('Failed to produce '.$target['path']);
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->info(sprintf(
            'Downloaded %d, rendered %d placeholders, skipped %d, failed %d. Demo images live in public/demo.',
            $downloaded,
            $placeholders,
            $skipped,
            $failed,
        ));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array<int, array{url: ?string, path: string, model: Model, attribute: string, label: string, width: int, height: int}>
     */
    private function productTargets(): array
    {
        $targets = [];

        foreach (Product::query()->with('images')->get() as $product) {
            foreach ($product->images as $image) {
                if (! $this->isManaged($image->path)) {
                    continue;
                }

                $targets[] = [
                    'url' => $this->isRemote($image->path) ? $image->path : null,
                    'path' => 'demo/products/'.$product->slug.'-'.($image->position + 1).'.jpg',
                    'model' => $image,
                    'attribute' => 'path',
                    'label' => $product->name,
                    'width' => 1000,
                    'height' => 1000,
                ];
            }
        }

        return $targets;
    }

    /**
     * @return array<int, array{url: ?string, path: string, model: Model, attribute: string, label: string, width: int, height: int}>
     */
    private function categoryTargets(): array
    {
        $targets = [];

        foreach (Category::query()->get() as $category) {
            if (! $this->isManaged($category->image)) {
                continue;
            }

            $targets[] = [
                'url' => $this->isRemote($category->image) ? $category->image : null,
                'path' => 'demo/categories/'.$category->slug.'.jpg',
                'model' => $category,
                'attribute' => 'image',
                'label' => $category->name,
                'width' => 1200,
                'height' => 800,
            ];
        }

        return $targets;
    }

    /**
     * @return array<int, array{url: ?string, path: string, model: Model, attribute: string, label: string, width: int, height: int}>
     */
    private function bannerTargets(): array
    {
        $targets = [];

        foreach (Banner::query()->get() as $banner) {
            if (! $this->isManaged($banner->image)) {
                continue;
            }

            $targets[] = [
                'url' => $this->isRemote($banner->image) ? $banner->image : null,
                'path' => 'demo/banners/'.Str::slug($banner->title).'.jpg',
                'model' => $banner,
                'attribute' => 'image',
                'label' => $banner->title,
                'width' => 1920,
                'height' => 1080,
            ];
        }

        return $targets;
    }

    private function isManaged(?string $path): bool
    {
        if (! is_string($path)) {
            return false;
        }

        return $this->isRemote($path) || str_starts_with($path, '/demo/');
    }

    private function isRemote(?string $url): bool
    {
        return is_string($url)
            && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'));
    }

    private function download(string $url, string $destination): bool
    {
        try {
            $response = Http::timeout(30)->get($url);
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        if (! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            return false;
        }

        File::ensureDirectoryExists(dirname($destination));
        File::put($destination, $response->body());

        return is_file($destination);
    }

    /**
     * Render a branded placeholder JPEG so the storefront renders offline when
     * the demo catalogue cannot be downloaded.
     */
    private function renderPlaceholder(string $destination, string $label, int $width, int $height): bool
    {
        if (! function_exists('imagecreatetruecolor')) {
            return false;
        }

        $canvas = imagecreatetruecolor($width, $height);

        $this->paintGradient($canvas, $width, $height);
        $font = $this->fontPath();

        $this->drawWordmark($canvas, $width, $height, $font);
        $this->drawLabel($canvas, $label, $width, $height, $font);

        File::ensureDirectoryExists(dirname($destination));
        $saved = imagejpeg($canvas, $destination, 88);
        imagedestroy($canvas);

        return $saved && is_file($destination);
    }

    private function paintGradient(GdImage $canvas, int $width, int $height): void
    {
        [$minRed, $minGreen, $minBlue] = $this->gradient['min'];
        [$maxRed, $maxGreen, $maxBlue] = $this->gradient['max'];

        for ($y = 0; $y < $height; $y++) {
            $ratio = $height > 1 ? $y / ($height - 1) : 0.0;

            $color = imagecolorallocate(
                $canvas,
                (int) round($minRed - (($minRed - $maxRed) * $ratio)),
                (int) round($minGreen - (($minGreen - $maxGreen) * $ratio)),
                (int) round($minBlue - (($minBlue - $maxBlue) * $ratio)),
            );

            imageline($canvas, 0, $y, $width, $y, $color);
        }
    }

    private function drawWordmark(GdImage $canvas, int $width, int $height, ?string $font): void
    {
        $color = imagecolorallocate($canvas, 176, 178, 186);
        $text = $font === null ? 'AUREN' : 'A U R E N';

        if ($font === null) {
            $x = (int) (($width - (imagefontwidth(5) * strlen($text))) / 2);
            imagestring($canvas, 5, $x, (int) round($height * 0.1), $text, $color);

            return;
        }

        $size = max(13, (int) round($width * 0.02));
        $box = imagettfbbox($size, 0, $font, $text);
        $x = (int) (($width - ($box[2] - $box[0])) / 2);

        imagettftext($canvas, $size, 0, $x, (int) round($height * 0.16), $color, $font, $text);
    }

    private function drawLabel(GdImage $canvas, string $label, int $width, int $height, ?string $font): void
    {
        $color = imagecolorallocate($canvas, 250, 250, 252);

        if ($font === null) {
            $text = Str::limit($label, 28, '');
            $x = (int) (($width - (imagefontwidth(5) * strlen($text))) / 2);
            imagestring($canvas, 5, max(0, $x), (int) ($height / 2), $text, $color);

            return;
        }

        $fontSize = max(18, (int) round($width * 0.038));
        $lines = $this->wrapText($label, $font, $fontSize, (int) ($width * 0.72));
        $lineHeight = (int) round($fontSize * 1.35);
        $startY = (int) (($height - ($lineHeight * count($lines))) / 2) + $fontSize;

        foreach ($lines as $index => $line) {
            $box = imagettfbbox($fontSize, 0, $font, $line);
            $x = (int) (($width - ($box[2] - $box[0])) / 2);

            imagettftext($canvas, $fontSize, 0, $x, $startY + ($index * $lineHeight), $color, $font, $line);
        }
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, string $font, int $fontSize, int $maxWidth): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            $box = imagettfbbox($fontSize, 0, $font, $candidate);
            $candidateWidth = $box[2] - $box[0];

            if ($current !== '' && $candidateWidth > $maxWidth) {
                $lines[] = $current;
                $current = $word;

                continue;
            }

            $current = $candidate;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines === [] ? [$text] : $lines;
    }

    private function fontPath(): ?string
    {
        $candidates = [
            'C:/Windows/Fonts/arialbd.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
