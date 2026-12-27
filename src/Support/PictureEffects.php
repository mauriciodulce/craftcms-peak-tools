<?php

namespace MauricioDulce\PeakTools\Support;

use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Image\Events\AssetTransformsInvalidating;
use CraftCms\Cms\Image\Images;
use CraftCms\Cms\Image\ImageTransformHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Intervention\Image\Direction;
use Intervention\Image\Interfaces\ImageInterface;

/**
 * The effects of Peak's `picture` tag (Glide's manipulators), which Craft's image transforms don't have.
 * Images are generated on their first request and kept in `storage/app/peak-tools/picture`.
 */
class PictureEffects
{
    public const NAMES = ['bg', 'blur', 'brightness', 'contrast', 'filter', 'flip', 'gamma', 'orient', 'pixelate', 'sharpen'];

    /**
     * The valid effects, with the limits Glide has. Anything else is ignored.
     *
     * @param  array<string, mixed>  $effects
     * @return array<string, string>
     */
    public static function normalize(array $effects): array
    {
        $between = fn (mixed $value, float $min, float $max) => is_numeric($value) && $value >= $min && $value <= $max;

        return collect(Arr::only($effects, self::NAMES))
            ->filter(fn (mixed $value, string $name) => match ($name) {
                'bg' => is_string($value) && preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $value),
                'blur', 'sharpen' => $between($value, 1, 100),
                'brightness', 'contrast' => $between($value, -100, 100) && (int) $value !== 0,
                'filter' => in_array($value, ['greyscale', 'sepia'], true),
                'flip' => in_array($value, ['h', 'v', 'both'], true),
                'gamma' => $between($value, 0.1, 9.99),
                // Craft already applies the EXIF orientation, which is what `auto` does.
                'orient' => in_array((string) $value, ['90', '180', '270'], true),
                'pixelate' => $between($value, 1, 1000),
            })
            ->map(fn (mixed $value, string $name) => $name === 'bg' ? ltrim($value, '#') : (string) $value)
            ->sortKeys()
            ->all();
    }

    /** @param array<string, string> $effects Normalized effects */
    public static function url(Asset $asset, int $width, ?int $height, ?string $format, int $quality, array $effects): string
    {
        return URL::signedRoute('craftcms-peak-tools.picture', array_filter([
            'id' => $asset->id,
            'w' => $width,
            'h' => $height,
            'format' => $format ?? ImageTransformHelper::detectTransformFormat($asset),
            'quality' => $quality,
            ...$effects,
            // Changes the URL when the image or its focal point does.
            'v' => substr(md5($asset->dateModified?->getTimestamp().'-'.$asset->getFocalPoint(true)), 0, 8),
        ], fn (mixed $value) => $value !== null), absolute: false);
    }

    /**
     * Returns the path to the generated image.
     *
     * @param  array<string, mixed>  $params  The query string of a signed URL
     */
    public static function generate(Asset $asset, array $params): string
    {
        $params = Arr::only($params, ['w', 'h', 'format', 'quality', 'v', ...self::NAMES]);
        ksort($params);

        $directory = self::directory($asset);
        $path = "{$directory}/".md5(serialize($params)).".{$params['format']}";

        if (is_file($path)) {
            return $path;
        }

        $effects = self::normalize($params);
        $width = (int) $params['w'];
        $height = isset($params['h']) ? (int) $params['h'] : null;
        $orient = (int) ($effects['orient'] ?? 0);

        if (in_array($orient, [90, 270], true) && $height) {
            [$width, $height] = [$height, $width];
        }

        $raster = app(Images::class)->loadImage(ImageTransformHelper::getLocalImageSource($asset));
        $raster->setQuality((int) $params['quality']);
        $raster->scaleAndCrop($width, $height, true, $asset->getHasFocalPoint() ? $asset->getFocalPoint() : 'center-center');
        self::apply($raster->getInterventionImage(), $effects);

        // Written aside first, so a simultaneous request never reads half an image.
        File::ensureDirectoryExists($directory);
        $temp = "{$directory}/".Str::random().".{$params['format']}";
        $raster->saveAs($temp);
        rename($temp, $path);

        return $path;
    }

    /** Deletes an asset's images when Craft invalidates its transforms. */
    public static function handleInvalidation(AssetTransformsInvalidating $event): void
    {
        File::deleteDirectory(self::directory($event->asset));
    }

    /**
     * Applies the effects in Glide's order.
     *
     * @param  array<string, string>  $effects
     */
    private static function apply(ImageInterface $image, array $effects): void
    {
        if (isset($effects['orient'])) {
            $image->rotate((float) $effects['orient']);
        }

        if (isset($effects['brightness'])) {
            $image->brightness((int) $effects['brightness']);
        }

        if (isset($effects['contrast'])) {
            $image->contrast((int) $effects['contrast']);
        }

        if (isset($effects['gamma'])) {
            $image->gamma((float) $effects['gamma']);
        }

        if (isset($effects['sharpen'])) {
            $image->sharpen((int) $effects['sharpen']);
        }

        match ($effects['filter'] ?? null) {
            'greyscale' => $image->grayscale(),
            'sepia' => $image->grayscale()->brightness(-10)->contrast(10)->colorize(38, 27, 12)->brightness(-10)->contrast(10),
            default => null,
        };

        if (in_array($effects['flip'] ?? null, ['h', 'both'], true)) {
            $image->flip(Direction::HORIZONTAL);
        }

        if (in_array($effects['flip'] ?? null, ['v', 'both'], true)) {
            $image->flip(Direction::VERTICAL);
        }

        if (isset($effects['blur'])) {
            $image->blur((int) $effects['blur']);
        }

        if (isset($effects['pixelate'])) {
            $image->pixelate((int) $effects['pixelate']);
        }

        if (isset($effects['bg'])) {
            $image->fillTransparentAreas($effects['bg']);
        }
    }

    private static function directory(Asset $asset): string
    {
        return storage_path("app/peak-tools/picture/{$asset->id}");
    }
}
