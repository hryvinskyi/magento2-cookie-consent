<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcome;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRow;
use Hryvinskyi\CookieConsent\Model\Observation\Observation;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\SightingPage;

/**
 * The Observed page's data contract (`Test/_contract/admin-pages/observed-data.json`), which the island's tests read
 * as the server's answers, and the rows and outcomes it is presented from
 */
class ObservedFixture
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/observed-data.json';

    /**
     * A part of the contract: `row`, `declaredRow`, `outcome`, `refusedOutcome`, `collection` or `counts`
     *
     * @param string $part
     * @return array<mixed>
     */
    public static function at(string $part): array
    {
        $value = json_decode((string) file_get_contents(self::CONTRACT), true, 512, JSON_THROW_ON_ERROR);
        $value = is_array($value) ? ($value[$part] ?? null) : null;
        if (!is_array($value)) {
            throw new \LogicException('observed-data.json holds no object at ' . $part);
        }

        return $value;
    }

    /**
     * A waiting name of a known tracker, seen before consent, its share a share of visits
     *
     * @return ObservationListRowInterface
     */
    public static function waitingRow(): ObservationListRowInterface
    {
        $suggestion = new class implements SuggestionInterface {
            public function getObservationId(): int
            {
                return 11;
            }

            public function getAdvisor(): string
            {
                return 'catalogue';
            }

            public function getCategoryCode(): string
            {
                return 'statistics';
            }

            public function getPattern(): string
            {
                return '_exa_uid_*';
            }

            public function getProvider(): string
            {
                return 'Example Analytics';
            }

            public function getProviderUrl(): string
            {
                return 'https://analytics.example/privacy';
            }

            public function getPurpose(): string
            {
                return 'Recognises a returning visitor in recordings and surveys.';
            }

            public function getRetention(): string
            {
                return '1 year';
            }

            public function getConfidence(): float
            {
                return 1.0;
            }

            public function isEstimated(): bool
            {
                return false;
            }
        };

        return new ObservationListRow(
            observation: new Observation(
                11,
                StorageKind::Cookie,
                '_exa_uid_3912',
                ObservationStatus::Waiting,
                Evidence::Browser,
                7,
                '2026-11-09',
                '2026-11-15',
                '/',
                'static.analytics.example',
                null
            ),
            flag: ObservationState::Before,
            sightings: 4812,
            share: 0.311749,
            shareBasis: ShareBasis::Visits,
            pages: [new SightingPage('/', 1620, '2026-11-15'), new SightingPage('/bags.html', 1204, '2026-11-14')],
            storeIds: [1, 2],
            catalogueSuggestion: $suggestion
        );
    }

    /**
     * A name an advising run declared and nobody reviewed, no sighting of the period saying its consent state, its
     * share a share of reports
     *
     * @return ObservationListRowInterface
     */
    public static function declaredRow(): ObservationListRowInterface
    {
        return new ObservationListRow(
            observation: new Observation(
                21,
                StorageKind::Cookie,
                '_exb_click',
                ObservationStatus::Declared,
                Evidence::Browser,
                3,
                '2026-11-02',
                '2026-11-14',
                '',
                'tags.ads.example',
                7
            ),
            flag: ObservationState::Unknown,
            shareBasis: ShareBasis::Reports,
            trackerPattern: '_exb_click',
            trackerCategoryCode: 'statistics',
            trackerProvider: 'Example Ads',
            automaticAdvisor: 'catalogue',
            decidedAt: 1794316800,
            automaticConfidence: 0.9
        );
    }

    /**
     * A declaration that created the rule holding the host back
     *
     * @return DeclareOutcomeInterface
     */
    public static function declaredOutcome(): DeclareOutcomeInterface
    {
        return new DeclareOutcome(
            DeclareResult::Declared,
            11,
            '_exa_uid_3912',
            '',
            '_exa_uid_*',
            'statistics',
            HoldBackResult::Created,
            'static.analytics.example',
            'Example Analytics',
            'statistics',
            true,
            31,
            9
        );
    }

    /**
     * A declaration the tracker's rules refused: the pattern is another tracker's
     *
     * @return DeclareOutcomeInterface
     */
    public static function refusedOutcome(): DeclareOutcomeInterface
    {
        return new DeclareOutcome(
            DeclareResult::TrackerRefused,
            12,
            '_exc_visitor',
            'pattern_taken',
            '',
            '',
            HoldBackResult::None,
            '',
            '',
            '',
            false
        );
    }
}
