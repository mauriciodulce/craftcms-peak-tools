<?php

namespace MauricioDulce\PeakTools\Jobs;

use CraftCms\Cms\Asset\Volumes;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use MauricioDulce\PeakTools\Support\MissingAlt;

class UpdateMissingAltCache implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $uniqueFor = 180;

    public function __construct(private readonly int $volumeId) {}

    public function uniqueId(): string
    {
        return (string) $this->volumeId;
    }

    public function handle(Volumes $volumes): void
    {
        if ($volume = $volumes->getVolumeById($this->volumeId)) {
            MissingAlt::refresh($volume);
        }
    }
}
