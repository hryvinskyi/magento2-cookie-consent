<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackersResult;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;

/**
 * A catalogue over the tracker store: its entries no tracker declares, declared into the store on request
 */
class KnownTrackersFake implements KnownTrackersInterface
{
    /**
     * @var list<list<KnownTrackerInterface>>
     */
    public array $declareCalls = [];

    /**
     * @param TrackerStoreFake $store
     * @param list<KnownTrackerInterface> $entries
     */
    public function __construct(private readonly TrackerStoreFake $store, private readonly array $entries)
    {
    }

    public function undeclared(): array
    {
        return array_values(array_filter(
            $this->entries,
            fn (KnownTrackerInterface $entry): bool
                => $this->store->find($entry->getStorageKind(), $entry->getPattern()) === null
        ));
    }

    public function declare(array $entries): KnownTrackersResultInterface
    {
        $this->declareCalls[] = $entries;
        $declared = [];
        $skipped = [];
        foreach ($entries as $entry) {
            if ($this->store->find($entry->getStorageKind(), $entry->getPattern()) !== null) {
                $skipped[] = ['entry' => $entry, 'reason' => TrackerRuleReason::PatternTaken];
                continue;
            }
            if (!$this->store->hasCategory($entry->getCategoryCode())) {
                $skipped[] = ['entry' => $entry, 'reason' => TrackerRuleReason::CategoryUnknown];
                continue;
            }
            $this->store->hold(new TrackerFake(
                $entry->getPattern(),
                $entry->getStorageKind(),
                $entry->getCategoryCode(),
                $entry->getProvider(),
                $entry->getProviderUrl(),
                $entry->isRequired(),
                TrackerInterface::ORIGIN_CATALOG,
                null,
                true,
                $entry->getPurposePhrase(),
                $entry->getRetentionPhrase(),
                null,
                TrackerInterface::SOURCE_KNOWN
            ));
            $declared[] = $entry;
        }

        return new KnownTrackersResult($declared, $skipped);
    }
}
