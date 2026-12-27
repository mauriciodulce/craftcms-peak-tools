<?php

namespace MauricioDulce\PeakTools\Install;

use CraftCms\Cms\Asset\Data\Volume;
use CraftCms\Cms\Asset\Volumes;
use CraftCms\Cms\Entry\Conditions\EntryCondition;
use CraftCms\Cms\Entry\Data\EntryType;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Entry\EntryTypes;
use CraftCms\Cms\Field\Assets;
use CraftCms\Cms\Field\Color;
use CraftCms\Cms\Field\Conditions\LightswitchFieldConditionRule;
use CraftCms\Cms\Field\Fields;
use CraftCms\Cms\Field\Lightswitch;
use CraftCms\Cms\Field\PlainText;
use CraftCms\Cms\FieldLayout\LayoutElements\CustomField;
use CraftCms\Cms\FieldLayout\LayoutElements\Heading;
use CraftCms\Cms\FieldLayout\LayoutElements\Markdown;
use CraftCms\Cms\Section\Data\Section;
use CraftCms\Cms\Section\Data\SectionSiteSettings;
use CraftCms\Cms\Section\Enums\SectionType;
use CraftCms\Cms\Section\Sections;
use CraftCms\Cms\Site\Sites;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Peak Tools' `globals_browser_appearance_*` fieldsets as Craft fields, in the
 * `browserAppearance` single, plus the volume that holds the favicons. Also creates the
 * fields to add to image volumes (`exemptFromAlt`) and buttons (`trackerEvent`).
 */
class ContentModel
{
    /** Handle of both the single and its entry type. */
    private const SINGLE = 'browserAppearance';

    private const VOLUME = 'favicons';

    private const FIELDS = [
        'disableTelephoneDetection', 'disableEmailDetection', 'disableAddressDetection', 'displayStandalone',
        'useFavicons', 'faviconSvg', 'faviconBackground', 'safariIcon', 'override180', 'override512',
        'exemptFromAlt', 'trackerEvent',
    ];

    public function __construct(
        private readonly Fields $fields,
        private readonly EntryTypes $entryTypes,
        private readonly Sections $sections,
        private readonly Volumes $volumes,
        private readonly Sites $sites,
    ) {}

    public function create(): void
    {
        // Sites that already have Peak's browser appearance keep theirs, content included.
        if (! $this->sections->getSectionByHandle(self::SINGLE)) {
            $this->createVolume();
            $this->createFields();
            $this->createSingle();
        }

        if (! $this->fields->getFieldByHandle('exemptFromAlt')) {
            $this->field(Lightswitch::class, 'exemptFromAlt', 'Exempt', "When enabled, this image won't show up in the control panel dashboard as an image that misses alt text. Images without an alt text will automatically be hidden for screen readers.", [
                'default' => false,
                'onLabel' => "This image doesn't need an alt text.",
            ]);
        }

        if (! $this->fields->getFieldByHandle('trackerEvent')) {
            $this->field(PlainText::class, 'trackerEvent', 'Tracker event', 'Add the name of the event you want to be fired on click. These events only fire in the environments where trackers are enabled. Allowed: `A-Z`, `a-z`, `0-9`, `-`, `_`.', [
                'placeholder' => 'my-custom-event',
                'translationMethod' => 'site',
            ]);
        }
    }

    public function delete(): void
    {
        if ($section = $this->sections->getSectionByHandle(self::SINGLE)) {
            $this->sections->deleteSection($section);
        }

        if ($entryType = $this->entryTypes->getEntryTypeByHandle(self::SINGLE)) {
            $this->entryTypes->deleteEntryType($entryType);
        }

        $this->removeFromLayouts();

        foreach (self::FIELDS as $handle) {
            if ($field = $this->fields->getFieldByHandle($handle)) {
                $this->fields->deleteField($field);
            }
        }

        if ($volume = $this->volumes->getVolumeByHandle(self::VOLUME)) {
            $this->volumes->deleteVolume($volume);
        }
    }

    /** Takes the fields that were added by hand out of the entry types and volumes that have them. */
    private function removeFromLayouts(): void
    {
        $uids = collect(['exemptFromAlt', 'trackerEvent'])
            ->map(fn (string $handle) => $this->fields->getFieldByHandle($handle)?->uid)
            ->filter();

        foreach ([...$this->entryTypes->getAllEntryTypes(), ...$this->volumes->getAllVolumes()] as $model) {
            $layout = $model->getFieldLayout();
            $config = $layout->getConfig();
            $changed = false;

            foreach ($config['tabs'] ?? [] as $i => $tab) {
                $elements = array_filter($tab['elements'] ?? [], fn (array $element) => ! $uids->contains($element['fieldUid'] ?? null));
                $changed = $changed || count($elements) !== count($tab['elements'] ?? []);
                $config['tabs'][$i]['elements'] = array_values($elements);
            }

            if (! $changed) {
                continue;
            }

            $newLayout = $this->fields->createLayout(['type' => $layout->type, ...$config]);
            $newLayout->id = $layout->id;
            $newLayout->uid = $layout->uid;
            $model->setFieldLayout($newLayout);

            $this->ensure(
                $model instanceof EntryType ? $this->entryTypes->saveEntryType($model) : $this->volumes->saveVolume($model),
                $model,
                $model->handle,
            );
        }
    }

    private function createVolume(): void
    {
        if ($this->volumes->getVolumeByHandle(self::VOLUME)) {
            return;
        }

        $volume = new Volume([
            'name' => 'Favicons',
            'handle' => self::VOLUME,
            'disk' => 'favicons',
            'hasUrls' => true,
        ]);

        $this->ensure($this->volumes->saveVolume($volume), $volume, self::VOLUME);
    }

    private function createFields(): void
    {
        $this->toggle('disableTelephoneDetection', 'Disable telephone detection', 'Disables phone number detection.');
        $this->toggle('disableEmailDetection', 'Disable e-mail detection', 'Disables e-mail address detection.');
        $this->toggle('disableAddressDetection', 'Disable address detection', 'Disables address detection.');
        $this->toggle('displayStandalone', 'Display standalone', "Run PWA's in a standalone browser mode.");

        $this->toggle('useFavicons', 'Use favicons', 'Enable if you want to generate favicons. **Important**: you need to have the PHP Imagick module installed.');
        $this->image('faviconSvg', 'Favicon SVG', 'The full color SVG favicon for [modern browsers](https://caniuse.com/link-icon-svg).', 'Add an SVG');
        $this->field(Color::class, 'faviconBackground', 'Background', 'The PWA-icons will use the full color SVG with this color as a background.', [
            'allowCustomColors' => true,
            'palette' => [['color' => '#ffffff', 'label' => 'White', 'default' => true]],
        ]);
        $this->image('safariIcon', 'Safari icon', 'A 32x32 PNG image used for Safari. Will be focal cropped to this dimension and 16x16.');
        $this->image('override180', 'Override 180x180', "A 180x180 PNG image override icon for PWA's. Will be focal cropped to this dimension.");
        $this->image('override512', 'Android Chrome icon', "A 512x512 PNG image override icon for PWA's. Will be focal cropped to this dimension.");
    }

    private function createSingle(): void
    {
        $useFavicons = $this->customField('useFavicons');
        $condition = $this->condition($useFavicons);

        $entryType = new EntryType([
            'name' => 'Browser appearance',
            'handle' => self::SINGLE,
            'color' => 'rose',
            'icon' => 'globe',
            'hasTitleField' => false,
            'titleFormat' => 'Browser appearance',
            'showSlugField' => false,
            'showStatusField' => false,
            'showPostDateField' => false,
            'showExpiryDateField' => false,
        ]);

        $layout = $this->fields->createLayout([
            'type' => Entry::class,
            'tabs' => [
                $this->tab('General', [
                    ...$this->heading('Universal', 'Configure universal meta tags.'),
                    $this->customField('disableTelephoneDetection', 33),
                    $this->customField('disableEmailDetection', 33),
                    $this->customField('disableAddressDetection', 33),
                    $this->customField('displayStandalone', 33),
                ]),
                $this->tab('Favicons', [
                    ...$this->heading('Favicons', 'Configure favicons so they can be automatically generated.'),
                    $useFavicons,
                    $this->customField('faviconSvg', 50, $condition),
                    $this->customField('faviconBackground', 50, $condition),
                    ...$this->heading('Overrides', 'Override specific generated assets with your own.', $condition),
                    $this->customField('safariIcon', 33, $condition),
                    $this->customField('override180', 33, $condition),
                    $this->customField('override512', 33, $condition),
                ]),
            ],
        ]);
        $layout->uid = Str::uuid()->toString();
        $entryType->setFieldLayout($layout);
        $this->ensure($this->entryTypes->saveEntryType($entryType), $entryType, self::SINGLE);

        $section = new Section([
            'name' => 'Browser appearance',
            'handle' => self::SINGLE,
            'type' => SectionType::Single,
            'enableVersioning' => false,
        ]);
        $section->setEntryTypes([$entryType]);
        $section->setSiteSettings($this->sites->getAllSites()->mapWithKeys(fn ($site) => [
            $site->id => new SectionSiteSettings(['siteId' => $site->id, 'enabledByDefault' => true, 'hasUrls' => false]),
        ])->all());
        $this->ensure($this->sections->saveSection($section), $section, self::SINGLE);
    }

    private function toggle(string $handle, string $name, string $instructions): void
    {
        $this->field(Lightswitch::class, $handle, $name, $instructions, ['default' => false]);
    }

    private function image(string $handle, string $name, string $instructions, string $selectionLabel = 'Add an image'): void
    {
        $this->field(Assets::class, $handle, $name, $instructions, [
            'maxRelations' => 1,
            'restrictLocation' => true,
            'restrictedLocationSource' => 'volume:'.$this->volumes->getVolumeByHandle(self::VOLUME)->uid,
            'selectionLabel' => $selectionLabel,
        ]);
    }

    private function field(string $type, string $handle, string $name, string $instructions, array $settings): void
    {
        $field = $this->fields->createField([
            'type' => $type,
            'name' => $name,
            'handle' => $handle,
            'instructions' => $instructions,
            'translationMethod' => 'none',
            ...$settings,
        ]);

        $this->ensure($this->fields->saveField($field), $field, $handle);
    }

    private function tab(string $name, array $elements): array
    {
        return ['name' => $name, 'uid' => Str::uuid()->toString(), 'elements' => $elements];
    }

    private function heading(string $heading, string $content, ?array $condition = null): array
    {
        return [
            ['type' => Heading::class, 'uid' => Str::uuid()->toString(), 'heading' => $heading, 'elementCondition' => $condition],
            ['type' => Markdown::class, 'uid' => Str::uuid()->toString(), 'content' => $content, 'displayInPane' => false, 'elementCondition' => $condition],
        ];
    }

    private function customField(string $handle, int $width = 100, ?array $condition = null): array
    {
        return [
            'type' => CustomField::class,
            'uid' => Str::uuid()->toString(),
            'fieldUid' => $this->fields->getFieldByHandle($handle)?->uid
                ?? throw new RuntimeException("Peak Tools: the field `{$handle}` doesn't exist."),
            'width' => $width,
            'elementCondition' => $condition,
        ];
    }

    /** Only show an element when the given lightswitch is on. */
    private function condition(array $toggle): array
    {
        return [
            'class' => EntryCondition::class,
            'elementType' => Entry::class,
            'fieldContext' => 'global',
            'forQuery' => false,
            'conditionRules' => [
                'operator' => 'and',
                'rules' => [[
                    'class' => LightswitchFieldConditionRule::class,
                    'uid' => Str::uuid()->toString(),
                    'fieldUid' => $toggle['fieldUid'],
                    'layoutElementUid' => $toggle['uid'],
                    'value' => true,
                ]],
            ],
        ];
    }

    private function ensure(bool $saved, object $model, string $handle): void
    {
        if (! $saved) {
            throw new RuntimeException("Peak Tools couldn't save `{$handle}`: ".implode(' ', $model->errors()->all()));
        }
    }
}
