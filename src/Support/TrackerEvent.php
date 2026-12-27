<?php

namespace MauricioDulce\PeakTools\Support;

use MauricioDulce\PeakSeo\Support\Environment;
use MauricioDulce\PeakSeo\Support\Globals;
use MauricioDulce\PeakSeo\Support\Trackers;

/**
 * Tracker events for buttons (the last part of Peak's `snippets/_button_attributes`).
 * They use the trackers set up in Peak SEO, and do nothing without that plugin.
 */
class TrackerEvent
{
    /** Whether Peak SEO has a tracker that supports events. */
    public static function isSupported(): bool
    {
        return class_exists(Trackers::class) && (Globals::seo()->bool('useFathom') || Trackers::usesGoogle());
    }

    /** The `onclick` that fires the event, when the trackers run in the current environment. */
    public static function onclick(?string $event): ?string
    {
        // The characters Peak allows.
        $event = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $event);

        if ($event === '' || ! self::isSupported() || ! Environment::hasTrackers()) {
            return null;
        }

        return implode('; ', array_filter([
            Globals::seo()->bool('useFathom') ? "fathom.trackEvent('{$event}')" : null,
            Trackers::usesGoogle() ? "gtag({'event': '{$event}'})" : null,
        ]));
    }
}
