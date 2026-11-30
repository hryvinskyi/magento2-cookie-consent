<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationFlags;
use Hryvinskyi\CookieConsent\Model\Observation\SharePeriods;
use Hryvinskyi\CookieConsent\Model\Observation\SightingCountsInterface;
use Hryvinskyi\CookieConsent\Model\Visit\VisitLedgerInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FixedClock;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The waiting names set without consent, by host, through the real container over the real tables: the grouping,
 * the empty host of the shop's own pages, and the basis of the share switching with visit counting
 *
 * The clock stands in March 2001 and every count lies in that month, under store ids no store has and hosts no
 * script has; the hosts read back are narrowed to the test's own. The isolating transaction takes back every row and
 * the counting milestone; the configuration fixture takes back the setting.
 */
#[AppArea('global')]
#[DbIsolation(true)]
class ObservationFlagsTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'flags_';
    private const HOST = 'flags-a.test.example';
    private const OTHER_HOST = 'flags-b.test.example';

    /** 2001-03-07 12:00 UTC */
    private const NOW = 983966400;

    /** 2001-02-01 00:00 UTC */
    private const COUNTING_SINCE = 980985600;

    private const STORE = 9301;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $observations;

    /**
     * @var SightingTableRows
     */
    private SightingTableRows $sightings;

    protected function setUp(): void
    {
        $this->observations = self::service(ObservationTableRows::class);
        $this->sightings = self::service(SightingTableRows::class);
    }

    public function testTheContainerAnswersTheFlagsWithTheModulesOwn(): void
    {
        self::assertInstanceOf(ObservationFlags::class, self::service(ObservationFlagsInterface::class));
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
    public function testWaitingNamesSetWithoutConsentAreGroupedByHostWithTheShopsOwnUnderAnEmptyHost(): void
    {
        $this->seen('rec_user', self::HOST, 'before', 300);
        $this->seen('rec_session', self::HOST, 'refused', 310);
        $this->seen('pins', self::OTHER_HOST, 'refused', 140);
        $this->seen('pins_allowed', self::OTHER_HOST, 'allowed', 900);
        $this->seen('wishlist', '', 'before', 40);
        $this->seen('ignored', self::HOST, 'before', 999, 'ignored');
        self::service(SightingCountsInterface::class)->addReport('2001-03-05', self::STORE, 1000);

        $hosts = $this->ours($this->flags()->flaggedWaiting(7));

        self::assertSame(
            [
                [self::HOST, [self::PREFIX . 'rec_session', self::PREFIX . 'rec_user'], ObservationState::Before, 310],
                ['', [self::PREFIX . 'wishlist'], ObservationState::Before, 40],
                [self::OTHER_HOST, [self::PREFIX . 'pins'], ObservationState::Refused, 140],
            ],
            array_map(
                static fn (FlaggedHostInterface $host): array => [
                    $host->getHost(),
                    $host->getNames(),
                    $host->getFlag(),
                    $host->getSightings(),
                ],
                $hosts
            )
        );
        self::assertSame([0.31, ShareBasis::Reports], [$hosts[0]->getShare(), $hosts[0]->getShareBasis()]);
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    public function testWhileVisitsWereCountedTheWholePeriodTheShareIsOfTheVisits(): void
    {
        self::service(MilestonesInterface::class)->record(VisitSettingsInterface::COUNTING_SINCE, self::COUNTING_SINCE);
        self::service(VisitLedgerInterface::class)->add('2001-03-02', self::STORE, VisitKind::Asked, 1500);
        self::service(VisitLedgerInterface::class)->add('2001-03-06', self::STORE, VisitKind::Returning, 500);
        self::service(SightingCountsInterface::class)->addReport('2001-03-05', self::STORE, 100);
        $this->seen('track', self::HOST, 'before', 500);

        $host = $this->ours($this->flags()->flaggedWaiting(7))[0] ?? null;

        self::assertNotNull($host);
        self::assertSame([0.25, ShareBasis::Visits], [$host->getShare(), $host->getShareBasis()]);
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    public function testCountingSwitchedOnDuringThePeriodSharesOfTheReportingSessions(): void
    {
        self::service(MilestonesInterface::class)->record(VisitSettingsInterface::COUNTING_SINCE, self::NOW - 86400);
        self::service(VisitLedgerInterface::class)->add('2001-03-06', self::STORE, VisitKind::Asked, 2000);
        self::service(SightingCountsInterface::class)->addReport('2001-03-05', self::STORE, 1000);
        $this->seen('track', self::HOST, 'before', 500);

        $host = $this->ours($this->flags()->flaggedWaiting(7))[0] ?? null;

        self::assertNotNull($host);
        self::assertSame([0.5, ShareBasis::Reports], [$host->getShare(), $host->getShareBasis()]);
    }

    /**
     * Store a name with one day count in the period
     *
     * @param string $name without the prefix
     * @param string $host
     * @param string $state
     * @param int $sightings
     * @param string $status
     * @return void
     */
    private function seen(string $name, string $host, string $state, int $sightings, string $status = 'waiting'): void
    {
        $id = $this->observations->insert(
            StorageKind::Cookie,
            self::PREFIX . $name,
            ['initiator' => $host, 'status' => $status]
        );
        $this->sightings->insertDay($id, '2001-03-05', self::STORE, $state, $sightings);
    }

    /**
     * The hosts the test stored names for
     *
     * @param list<FlaggedHostInterface> $hosts
     * @return list<FlaggedHostInterface>
     */
    private function ours(array $hosts): array
    {
        return array_values(array_filter(
            $hosts,
            static fn (FlaggedHostInterface $host): bool => in_array(
                $host->getHost(),
                [self::HOST, self::OTHER_HOST],
                true
            ) || ($host->getHost() === '' && in_array(self::PREFIX . 'wishlist', $host->getNames(), true))
        ));
    }

    /**
     * The flags on the test's clock, built by the container
     *
     * @return ObservationFlagsInterface
     */
    private function flags(): ObservationFlagsInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        $periods = $objectManager->create(SharePeriods::class, ['clock' => new FixedClock(self::NOW)]);

        $flags = $objectManager->create(ObservationFlags::class, ['periods' => $periods]);
        self::assertInstanceOf(ObservationFlagsInterface::class, $flags);

        return $flags;
    }

    /**
     * A service the container builds
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private static function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
