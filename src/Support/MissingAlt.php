<?php

namespace MauricioDulce\PeakTools\Support;

use CraftCms\Cms\Asset\Data\Volume;
use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Asset\Enums\FileKind;
use CraftCms\Cms\Asset\Volumes;
use CraftCms\Cms\Element\Events\ElementDeleted;
use CraftCms\Cms\Element\Events\ElementRestored;
use CraftCms\Cms\Element\Events\ElementSaved;
use Illuminate\Support\Facades\Cache;
use MauricioDulce\PeakTools\Jobs\UpdateMissingAltCache;

/**
 * The images without alt text of a volume (port of Peak Tools' `Services/Service`).
 */
class MissingAlt
{
    /** @return list<array{url: ?string, filename: string, dateModified: int}> At most 100 images, newest first */
    public static function images(Volume $volume): array
    {
        return Cache::rememberForever(self::cacheKey($volume), function () use ($volume): array {
            $query = Asset::find()
                ->volumeId($volume->id)
                ->kind(FileKind::Image->value)
                ->hasAlt(false)
                ->orderByDesc('dateModified')
                ->limit(100);

            if ($volume->getFieldLayout()->getFieldByHandle('exemptFromAlt')) {
                $query->exemptFromAlt(false);
            }

            return array_map(fn (Asset $asset) => [
                'url' => $asset->getCpEditUrl(),
                'filename' => $asset->getFilename(),
                'dateModified' => $asset->dateModified?->getTimestamp() ?? 0,
            ], $query->all());
        });
    }

    public static function refresh(Volume $volume): void
    {
        Cache::forget(self::cacheKey($volume));
        self::images($volume);
    }

    /** Updates the list when an image is uploaded, saved, restored or deleted, if a widget has asked for it. */
    public static function handleAssetChange(ElementSaved|ElementDeleted|ElementRestored $event): void
    {
        $asset = $event->element;

        if (! $asset instanceof Asset || ! $asset->getVolumeId()) {
            return;
        }

        $volume = app(Volumes::class)->getVolumeById($asset->getVolumeId());

        if ($volume && Cache::has(self::cacheKey($volume))) {
            UpdateMissingAltCache::dispatch($volume->id)->afterCommit();
        }
    }

    private static function cacheKey(Volume $volume): string
    {
        return "craftcms-peak-tools.missing-alt.{$volume->uid}";
    }
}
