<?php

namespace MauricioDulce\PeakTools\Widgets;

use CraftCms\Cms\Asset\Data\Volume;
use CraftCms\Cms\Asset\Volumes;
use CraftCms\Cms\Dashboard\Widgets\Widget;
use CraftCms\Cms\Ui\Controls\Choice;
use CraftCms\Cms\Ui\Controls\Number;
use CraftCms\Cms\Ui\Nodes\Field;
use CraftCms\Cms\Ui\Ui;
use CraftCms\Cms\Ui\UiContext;
use Illuminate\Support\Collection;
use MauricioDulce\PeakTools\Support\MissingAlt;
use Override;

use function CraftCms\Cms\t;

/**
 * Lists the images that miss an alt text (port of Peak Tools' `images_missing_alt` widget).
 */
class ImagesMissingAlt extends Widget
{
    /** @var list<string>|string The UIDs of the volumes to check. All of them when empty. */
    public array|string $volumes = [];

    public ?int $limit = 5;

    #[Override]
    public static function displayName(): string
    {
        return t('Images without alt text', category: 'craftcms-peak-tools');
    }

    #[Override]
    public static function icon(): ?string
    {
        return 'image';
    }

    #[Override]
    public function getTitle(): ?string
    {
        return t('Assets without Alt Text in {volumes}', [
            'volumes' => $this->selectedVolumes()->map(fn (Volume $volume) => t($volume->name, category: 'site'))->implode(', '),
        ], 'craftcms-peak-tools');
    }

    #[Override]
    public function component(): ?string
    {
        return 'craft:html-widget';
    }

    #[Override]
    public function props(): array
    {
        $images = $this->selectedVolumes()
            ->flatMap(fn (Volume $volume) => MissingAlt::images($volume))
            ->sortByDesc('dateModified')
            ->values();

        return ['html' => view('craftcms-peak-tools::cp.widgets.images-missing-alt', [
            'images' => $images->take($this->limit ?: 5),
            'amount' => $images->count(),
        ])->render()];
    }

    #[Override]
    public function getRules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'between:1,100'],
        ];
    }

    #[Override]
    public function settingsUi(UiContext $context = new UiContext): ?Ui
    {
        return Ui::make([
            Field::make(t('Volumes'))
                ->instructions(t('Checks all volumes when none are selected.', category: 'craftcms-peak-tools'))
                ->control(Choice::make('volumes')
                    ->multiple()
                    ->options(app(Volumes::class)->getViewableVolumes()->map(fn (Volume $volume) => [
                        'label' => t($volume->name, category: 'site'),
                        'value' => $volume->uid,
                    ])->all())
                    ->value((array) ($this->volumes ?: []))),
            Field::make(t('Limit'))
                ->control(Number::make('limit')->value($this->limit)->min(1)->max(100)),
        ]);
    }

    /** @return Collection<int, Volume> The selected volumes that the user can view */
    private function selectedVolumes(): Collection
    {
        $uids = array_filter((array) $this->volumes);

        return app(Volumes::class)->getViewableVolumes()
            ->filter(fn (Volume $volume) => $uids === [] || in_array($volume->uid, $uids, true))
            ->values();
    }
}
