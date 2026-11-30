<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackerRowsInterface;

/**
 * The catalogues' entries the store has not declared, and declaring the ones a person chose
 *
 * What is declared is read from the tracker table in one query, every row as it is stored: an entry counts as
 * declared when a tracker of its storage kind has exactly its pattern, case included, whatever that tracker's
 * category. Declaring goes through the tracker factory and the tracker repository one entry at a time, so each
 * save is checked by the tracker rules and announces its policy change; the announcements coalesce into one flush.
 */
class KnownTrackers implements KnownTrackersInterface
{
    /**
     * @param KnownTrackerSourcesInterface $sources
     * @param DeclaredTrackerRowsInterface $rows
     * @param TrackerFactoryInterface $trackerFactory
     * @param TrackerRepositoryInterface $trackers
     * @param KnownTrackersResultFactoryInterface $resultFactory
     */
    public function __construct(
        private readonly KnownTrackerSourcesInterface $sources,
        private readonly DeclaredTrackerRowsInterface $rows,
        private readonly TrackerFactoryInterface $trackerFactory,
        private readonly TrackerRepositoryInterface $trackers,
        private readonly KnownTrackersResultFactoryInterface $resultFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function undeclared(): array
    {
        $declared = [];
        foreach ($this->rows->declared() as $row) {
            $declared[$row['storage_kind'] . ' ' . $row['pattern']] = true;
        }

        $undeclared = [];
        foreach ($this->sources->entries() as $entry) {
            if (!isset($declared[$entry->getStorageKind()->value . ' ' . $entry->getPattern()])) {
                $undeclared[] = $entry;
            }
        }

        return $undeclared;
    }

    /**
     * @inheritDoc
     */
    public function declare(array $entries): KnownTrackersResultInterface
    {
        $declared = [];
        $skipped = [];
        foreach ($entries as $entry) {
            try {
                $this->trackers->save($this->tracker($entry));
                $declared[] = $entry;
            } catch (TrackerRuleException $e) {
                $skipped[] = ['entry' => $entry, 'reason' => $e->getReason()];
            }
        }

        return $this->resultFactory->create($declared, $skipped);
    }

    /**
     * The tracker a person takes from the entry: origin "catalog", reviewed, the entry's required flag and phrases
     *
     * @param KnownTrackerInterface $entry
     * @return TrackerInterface
     */
    private function tracker(KnownTrackerInterface $entry): TrackerInterface
    {
        return $this->trackerFactory->known(
            $entry->getPattern(),
            $entry->getStorageKind(),
            $entry->getCategoryCode(),
            $entry->getProvider(),
            $entry->getProviderUrl(),
            $entry->getPurposePhrase(),
            $entry->getRetentionPhrase(),
            $entry->isRequired(),
            true
        );
    }
}
