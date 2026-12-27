<?php

namespace MauricioDulce\PeakTools;

use CraftCms\Cms\Condition\Events\ConditionRulesResolving;
use CraftCms\Cms\Element\Events\ElementDeleted;
use CraftCms\Cms\Element\Events\ElementRestored;
use CraftCms\Cms\Element\Events\ElementSaved;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Image\Events\AssetTransformsInvalidating;
use CraftCms\Cms\Plugin\Events\PluginInstalled;
use CraftCms\Cms\Plugin\Plugin as BasePlugin;
use CraftCms\Cms\ProjectConfig\ProjectConfig;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use MauricioDulce\PeakTools\Conditions\TrackerEventsConditionRule;
use MauricioDulce\PeakTools\Install\ContentModel;
use MauricioDulce\PeakTools\Listeners\GenerateFavicons;
use MauricioDulce\PeakTools\Support\MissingAlt;
use MauricioDulce\PeakTools\Support\PictureEffects;
use MauricioDulce\PeakTools\Widgets\ImagesMissingAlt;

/**
 * Peak Tools: Craft CMS port of studio1902/statamic-peak-tools.
 */
class Plugin extends BasePlugin
{
    /** `config/craftcms-peak-tools.php` is a regular Laravel config file, not a set of plugin setting overrides. */
    public bool $config = false;

    protected array $widgets = [
        ImagesMissingAlt::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/craftcms-peak-tools.php', 'craftcms-peak-tools');
        $this->registerDisk();
    }

    /** The disk of the favicons volume, unless the site configures its own. */
    private function registerDisk(): void
    {
        config()->set('filesystems.disks.favicons', config('filesystems.disks.favicons') ?? [
            'driver' => 'local',
            'root' => public_path('favicons'),
            'url' => '/favicons',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ]);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'craftcms-peak-tools');
        Blade::anonymousComponentNamespace('craftcms-peak-tools::navigation', 'craftcms-peak-tools');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/craftcms-peak-tools'),
        ], 'craftcms-peak-tools-views');

        $this->publishes([
            __DIR__.'/../config/craftcms-peak-tools.php' => config_path('craftcms-peak-tools.php'),
        ], 'craftcms-peak-tools-config');

        View::composer(
            ['craftcms-peak-tools::snippets.browser-appearance', 'craftcms-peak-tools::manifest.manifest'],
            fn ($view) => $view->with('browserAppearance', Entry::find()->section('browserAppearance')->one()),
        );

        Event::listen(ElementSaved::class, GenerateFavicons::class);
        Event::listen([ElementSaved::class, ElementDeleted::class, ElementRestored::class], MissingAlt::handleAssetChange(...));
        Event::listen(AssetTransformsInvalidating::class, PictureEffects::handleInvalidation(...));
        Event::listen(ConditionRulesResolving::class, TrackerEventsConditionRule::register(...));
    }

    public static function svgPath(string $name): string
    {
        return __DIR__."/../resources/svg/{$name}.svg";
    }

    /**
     * Creates the content model, unless the incoming project config already has it.
     */
    protected function afterInstall(): void
    {
        if (app(ProjectConfig::class)->get(ProjectConfig::PATH_PLUGINS.".{$this->handle}", true) !== null) {
            return;
        }

        Event::listen(PluginInstalled::class, function (PluginInstalled $event): void {
            if ($event->plugin === $this) {
                // `register()` hasn't run yet in the request that installs the plugin.
                $this->registerDisk();
                DB::transaction(fn () => app(ContentModel::class)->create());
            }
        });
    }

    protected function beforeUninstall(): void
    {
        if (! app(ProjectConfig::class)->isApplyingExternalChanges()) {
            app(ContentModel::class)->delete();
        }
    }
}
