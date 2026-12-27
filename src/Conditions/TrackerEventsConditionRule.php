<?php

namespace MauricioDulce\PeakTools\Conditions;

use CraftCms\Cms\Condition\BaseLightswitchConditionRule;
use CraftCms\Cms\Condition\Events\ConditionRulesResolving;
use CraftCms\Cms\Element\Conditions\Contracts\ElementConditionRuleInterface;
use CraftCms\Cms\Element\Contracts\ElementInterface;
use CraftCms\Cms\Entry\Conditions\EntryCondition;
use MauricioDulce\PeakTools\Support\TrackerEvent;

use function CraftCms\Cms\t;

/**
 * Peak's `tracker_events` field condition: only show the tracker event field when a tracker supports it.
 */
class TrackerEventsConditionRule extends BaseLightswitchConditionRule implements ElementConditionRuleInterface
{
    public static function register(ConditionRulesResolving $event): void
    {
        if ($event->condition instanceof EntryCondition && ! $event->condition->forQuery) {
            $event->conditionRules[] = self::class;
        }
    }

    public function getLabel(): string
    {
        return t('Trackers support events', category: 'craftcms-peak-tools');
    }

    public function matchElement(ElementInterface $element): bool
    {
        return $this->matchValue(TrackerEvent::isSupported());
    }
}
