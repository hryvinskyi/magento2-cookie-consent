<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;

/**
 * One row of the inbox as the Observed page reads it
 *
 * `{"id", "name", "kind", "status", "firstSeen", "lastSeen", "host", "flag", "sightings", "share", "basis", "pages":
 * [{"path", "sightings"}], "storeIds", "suggestion", "decidedAt", "decidedBy", "tracker"}`. The flag is the worst
 * consent state the name was seen in over the last seven days (`before`, `refused`, `allowed`, or `unknown` when no
 * sighting said); the share lies from 0 to 1 and is a share of the basis: `visits` while visits were counted the
 * whole period, `reports` — the browser sessions that reported anything — otherwise. The suggestion is the catalogue
 * of known trackers' (`{"category", "pattern", "provider", "providerUrl", "purpose", "retention"}`, its texts the
 * catalogue's source phrases) or null. The tracker is the one the observation was declared as (`{"id", "pattern",
 * "category", "provider", "automatic"}`), null for an observation that is not declared or whose tracker is gone;
 * `automatic` says the advising run declared it and nobody reviewed it yet, without naming the advisor.
 *
 * Names, hosts, paths and texts are what browsers reported or the catalogue holds: the island shows them as text.
 *
 * @phpstan-type Page array{path: string, sightings: int}
 * @phpstan-type Suggestion array{category: string, pattern: string, provider: string, providerUrl: string,
 *     purpose: string, retention: string}
 * @phpstan-type Tracker array{id: int, pattern: string, category: string, provider: string, automatic: bool}
 * @phpstan-type Row array{id: int, name: string, kind: string, status: string, firstSeen: string, lastSeen: string,
 *     host: string, flag: string, sightings: int, share: float, basis: string, pages: list<Page>, storeIds: list<int>,
 *     suggestion: Suggestion|null, decidedAt: int|null, decidedBy: string, tracker: Tracker|null}
 */
class ObservationRowPresenter
{
    /** The flag of a name no sighting of the period said the consent state of */
    public const FLAG_UNKNOWN = 'unknown';

    /** The places a share is rounded to: a hundredth of a percent */
    private const SHARE_PRECISION = 4;

    /** The scope whose name a provider that is the store is shown by: the default one, as the page has no other */
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(private readonly StoreProviderInterface $storeProvider)
    {
    }

    /**
     * The row as the page reads it
     *
     * @param ObservationListRowInterface $row
     * @return Row
     */
    public function row(ObservationListRowInterface $row): array
    {
        $observation = $row->getObservation();

        return [
            'id' => $observation->getId(),
            'name' => $observation->getName(),
            'kind' => $observation->getStorageKind()->value,
            'status' => $observation->getStatus()->value,
            'firstSeen' => $observation->getFirstSeenOn(),
            'lastSeen' => $observation->getLastSeenOn(),
            'host' => $observation->getInitiator(),
            'flag' => $this->flag($row->getFlag()),
            'sightings' => $row->getSightings(),
            'share' => round($row->getShare(), self::SHARE_PRECISION),
            'basis' => $row->getShareBasis()->value,
            'pages' => array_map(
                static fn (SightingPageInterface $page): array => [
                    'path' => $page->getPath(),
                    'sightings' => $page->getSightings(),
                ],
                $row->getPages()
            ),
            'storeIds' => $row->getStoreIds(),
            'suggestion' => $this->suggestion($row->getCatalogueSuggestion()),
            'decidedAt' => $row->getDecidedAt(),
            'decidedBy' => $row->getDecidedBy(),
            'tracker' => $this->tracker($row),
        ];
    }

    /**
     * The flag's code: the state's own, or `unknown` for a state no sighting said
     *
     * @param ObservationState $flag
     * @return string
     */
    private function flag(ObservationState $flag): string
    {
        return $flag === ObservationState::Unknown ? self::FLAG_UNKNOWN : $flag->value;
    }

    /**
     * The catalogue's suggestion, or null
     *
     * @param SuggestionInterface|null $suggestion
     * @return Suggestion|null
     */
    private function suggestion(?SuggestionInterface $suggestion): ?array
    {
        return $suggestion === null ? null : [
            'category' => $suggestion->getCategoryCode(),
            'pattern' => $suggestion->getPattern(),
            'provider' => $this->storeProvider->shown($suggestion->getProvider(), self::DEFAULT_STORE_ID),
            'providerUrl' => $suggestion->getProviderUrl(),
            'purpose' => $suggestion->getPurpose(),
            'retention' => $suggestion->getRetention(),
        ];
    }

    /**
     * The tracker the observation was declared as, or null
     *
     * @param ObservationListRowInterface $row
     * @return Tracker|null
     */
    private function tracker(ObservationListRowInterface $row): ?array
    {
        $observation = $row->getObservation();
        $trackerId = $observation->getTrackerId();
        if ($observation->getStatus() !== ObservationStatus::Declared || $trackerId === null) {
            return null;
        }

        return [
            'id' => $trackerId,
            'pattern' => $row->getTrackerPattern(),
            'category' => $row->getTrackerCategoryCode(),
            'provider' => $this->storeProvider->shown($row->getTrackerProvider(), self::DEFAULT_STORE_ID),
            'automatic' => $row->isDeclaredAutomatically(),
        ];
    }
}
