<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListPageFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\SightingPageFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRowsInterface;

/**
 * The inbox listed in the same number of queries whatever a page holds: the basis of the shares, the count, the page
 * with its trackers and its sightings, the page's suggestions and the page's pages
 *
 * A row the module cannot read as an observation (a value only a hand edit stores) is left out of the page, and a
 * stored suggestion the suggestion factory refuses today reads as absent, as the suggestion repository reads it. A
 * declaration is automatic when its tracker is not reviewed: no person declares a tracker unreviewed. Its advisor is
 * the tracker's origin, and its confidence the one that advisor stored for the observation, else the tracker's own.
 *
 * A row's sightings are those of the last {@see ObservationListRowInterface::SIGHTING_DAYS} UTC days: its flag is the
 * worst state they name, its share is of the period's basis, and its pages are the most seen ones.
 *
 * @phpstan-import-type ListRow from ObservationListRowsInterface
 * @phpstan-import-type PageRow from SightingRowsInterface
 * @phpstan-import-type SharePeriod from SharePeriods
 * @phpstan-import-type SuggestionRow from SuggestionRowsInterface
 */
class ObservationList implements ObservationListInterface
{
    /**
     * @param ObservationListRowsInterface $rows
     * @param ObservationRowMapper $observations
     * @param SuggestionFactoryInterface $suggestions
     * @param ObservationListRowFactoryInterface $rowFactory
     * @param ObservationListPageFactoryInterface $pageFactory
     * @param SharePeriods $periods
     * @param SightingRowsInterface $sightings
     * @param SightingShare $shares
     * @param SightingPageFactoryInterface $sightingPages
     * @param SightingStates $states
     */
    public function __construct(
        private readonly ObservationListRowsInterface $rows,
        private readonly ObservationRowMapper $observations,
        private readonly SuggestionFactoryInterface $suggestions,
        private readonly ObservationListRowFactoryInterface $rowFactory,
        private readonly ObservationListPageFactoryInterface $pageFactory,
        private readonly SharePeriods $periods,
        private readonly SightingRowsInterface $sightings,
        private readonly SightingShare $shares,
        private readonly SightingPageFactoryInterface $sightingPages,
        private readonly SightingStates $states
    ) {
    }

    /**
     * @inheritDoc
     */
    public function list(ObservationListQueryInterface $query): ObservationListPageInterface
    {
        $tab = $query->getTab();
        $search = $query->getSearch();
        $flaggedOnly = $query->isFlaggedOnly();
        $offset = $query->getOffset();
        $period = $this->periods->lastDays(ObservationListRowInterface::SIGHTING_DAYS);
        $since = $period['from'];
        $total = $this->rows->count($tab, $search, $flaggedOnly ? $since : null);
        $listed = $offset < $total
            ? $this->rows->page($tab, $search, $flaggedOnly, $since, $offset, $query->getLimit())
            : [];

        $ids = array_map(static fn (array $row): int => $row['observation']['observation_id'], $listed);
        $suggestions = $this->rows->suggestions($ids);
        $pages = $this->sightings->pages($ids, SightingPageInterface::MAX_PAGES);

        $rows = [];
        foreach ($listed as $row) {
            $observation = $this->observations->observation($row['observation']);
            if ($observation !== null) {
                $rows[] = $this->row(
                    $observation,
                    $row,
                    $suggestions[$observation->getId()] ?? [],
                    $pages[$observation->getId()] ?? [],
                    $period
                );
            }
        }

        return $this->pageFactory->create($rows, $total, $offset + count($listed) < $total);
    }

    /**
     * The row of one observation
     *
     * @param ObservationInterface $observation
     * @param ListRow $row
     * @param list<SuggestionRow> $suggestionRows
     * @param list<PageRow> $pageRows
     * @param SharePeriod $period
     * @return ObservationListRowInterface
     */
    private function row(
        ObservationInterface $observation,
        array $row,
        array $suggestionRows,
        array $pageRows,
        array $period
    ): ObservationListRowInterface {
        $byAdvisor = [];
        foreach ($suggestionRows as $suggestionRow) {
            $suggestion = $this->suggestion($observation, $suggestionRow);
            if ($suggestion !== null) {
                $byAdvisor[$suggestion->getAdvisor()] = $suggestion;
            }
        }
        $catalogue = $byAdvisor[TrackerInterface::ORIGIN_CATALOG] ?? null;
        $tracker = $row['tracker'];
        $automatic = '';
        $confidence = null;
        if ($tracker !== null && !$tracker['is_reviewed']) {
            $automatic = $tracker['origin'];
            $confidence = ($byAdvisor[$automatic] ?? null)?->getConfidence() ?? $tracker['confidence'];
        }

        $pages = [];
        foreach (array_slice($pageRows, 0, SightingPageInterface::MAX_PAGES) as $pageRow) {
            $pages[] = $this->sightingPages->create($pageRow['path'], $pageRow['sightings'], $pageRow['last_seen_on']);
        }

        return $this->rowFactory->create(
            $observation,
            $this->states->worst($row['states']),
            $row['sightings'],
            $this->shares->share($row['sightings'], $period['whole']),
            $period['basis'],
            $pages,
            $row['store_ids'],
            count($byAdvisor) > ($catalogue === null ? 0 : 1),
            $row['decided_by'],
            $tracker['pattern'] ?? '',
            $tracker['category_code'] ?? '',
            $tracker['provider'] ?? '',
            $tracker['is_reviewed'] ?? false,
            $automatic,
            $row['decided_at'],
            $confidence,
            $catalogue
        );
    }

    /**
     * The suggestion a stored row holds; null when the suggestion factory refuses it
     *
     * @param ObservationInterface $observation
     * @param SuggestionRow $row
     * @return SuggestionInterface|null
     */
    private function suggestion(ObservationInterface $observation, array $row): ?SuggestionInterface
    {
        try {
            return $this->suggestions->create(
                $observation,
                $row['advisor'],
                $row['category_code'],
                $row['pattern'],
                $row['confidence'],
                $row['is_estimated'],
                $row['provider'],
                $row['provider_url'],
                $row['purpose'],
                $row['retention']
            );
        } catch (InvalidSuggestionException) {
            return null;
        }
    }
}
