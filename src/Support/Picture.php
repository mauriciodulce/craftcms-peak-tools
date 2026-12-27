<?php

namespace MauricioDulce\PeakTools\Support;

use CraftCms\Cms\Asset\Elements\Asset;

/**
 * Responsive image helpers: port of the `picture` tag from statamic-peak-tools
 * (`src/Tags/Picture.php`), with Craft image transforms in place of Glide.
 */
class Picture
{
    public const SIZES = '(min-width: 1280px) 640px, (min-width: 768px) 50vw, 90vw';

    /** @return list<int> */
    public static function defaultWidths(): array
    {
        return config('craftcms-peak-tools.picture.default_widths');
    }

    /** @return array<string, string> Format => MIME type, preferred first */
    public static function defaultFormats(): array
    {
        return config('craftcms-peak-tools.picture.default_formats');
    }

    /**
     * SVG and GIF images are output as they are, without transforms.
     */
    public static function isPassthrough(Asset $asset): bool
    {
        return in_array(strtolower($asset->getExtension()), ['svg', 'gif'], true);
    }

    /**
     * Height-to-width ratio for an aspect ratio such as `16/9`; null keeps the image's own.
     */
    public static function ratio(?string $aspectRatio): ?float
    {
        if (! $aspectRatio || ! str_contains($aspectRatio, '/')) {
            return null;
        }

        [$width, $height] = array_map('floatval', explode('/', trim($aspectRatio)));

        return $width > 0 ? $height / $width : null;
    }

    /**
     * The `srcset` for one format: every width, cropped around the focal point when a ratio is given.
     *
     * @param  array<string, string>  $effects  Normalized effects
     * @param  list<int>|null  $widths
     */
    public static function srcset(Asset $asset, string $format, ?float $ratio, int $quality = 85, array $effects = [], ?array $widths = null): string
    {
        $ratio ??= self::ownRatio($asset);

        return collect($widths ?: self::defaultWidths())
            ->map(fn (int $width) => self::url($asset, $width, $ratio ? (int) round($width * $ratio) : null, $format, $quality, $effects) . " {$width}w")
            ->implode(', ');
    }

    /**
     * The fallback `src`: 1024px wide in the image's original format.
     *
     * @param  array<string, string>  $effects  Normalized effects
     */
    public static function fallbackUrl(Asset $asset, int $quality = 85, array $effects = []): string
    {
        $ratio = self::ownRatio($asset) ?? 1;

        return self::url($asset, 1024, (int) round(1024 * $ratio), null, $quality, $effects);
    }

    /**
     * The alt text, ending with a period so screen readers pause after it.
     */
    public static function alt(Asset $asset): string
    {
        $alt = trim((string) $asset->alt);

        if ($alt !== '' && ! preg_match('/[.!?]$/', $alt)) {
            $alt .= '.';
        }

        return $alt;
    }

    private static function ownRatio(Asset $asset): ?float
    {
        $width = $asset->getWidth();
        $height = $asset->getHeight();

        return $width && $height ? $height / $width : null;
    }

    private static function url(Asset $asset, int $width, ?int $height, ?string $format, int $quality, array $effects): string
    {
        if ($effects) {
            return PictureEffects::url($asset, $width, $height, $format, $quality, $effects);
        }

        return $asset->transform(array_filter([
            'width' => $width,
            'height' => $height,
            'format' => $format,
            'quality' => $quality,
            'mode' => 'crop',
        ], fn ($value) => $value !== null))->url;
    }
}
