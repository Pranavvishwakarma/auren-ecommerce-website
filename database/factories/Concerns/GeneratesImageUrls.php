<?php

namespace Database\Factories\Concerns;

/**
 * Builds on-demand text-to-image URLs used by the demo factories and seeders.
 *
 * @phpstan-type ImageSize 'square_hd'|'square'|'portrait_4_3'|'portrait_16_9'|'landscape_4_3'|'landscape_16_9'
 */
trait GeneratesImageUrls
{
    /**
     * Build a text_to_image URL for the given art-directed prompt.
     *
     * @param  string  $prompt  A concrete, realistic product photo prompt.
     * @param  string  $size  One of: square_hd, square, portrait_4_3, portrait_16_9, landscape_4_3, landscape_16_9.
     */
    protected function imageUrl(string $prompt, string $size = 'square_hd'): string
    {
        return 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt='
            .rawurlencode($prompt)
            .'&image_size='.$size;
    }

    /**
     * Resolve a demo image to a bundled local asset, falling back to the
     * on-demand remote URL until the asset has been downloaded.
     *
     * Run `php artisan demo:images` to download the demo catalogue into
     * public/demo so the storefront works without network access.
     *
     * @param  string  $prompt  The art-directed prompt used for the remote fallback.
     * @param  string  $relativePath  The path under public/, e.g. demo/products/slug-1.jpg.
     * @param  string  $size  One of the supported image sizes.
     */
    protected function demoImage(string $prompt, string $relativePath, string $size = 'square_hd'): string
    {
        $relativePath = ltrim($relativePath, '/');

        return is_file(public_path($relativePath))
            ? '/'.$relativePath
            : $this->imageUrl($prompt, $size);
    }
}
