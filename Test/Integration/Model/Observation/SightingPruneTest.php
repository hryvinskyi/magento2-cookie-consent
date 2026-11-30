<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Observation\PrunerInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A pruning run through the real container over the real tables takes the sighting counters with it: day counts
 * older than any reader looks back, pages a name was not reported from for the kept days; the rest stays
 *
 * The counts belong to observations the test stores under the inbox fixture's prefix, seen today, so the run keeps
 * the observations themselves; the isolating transaction takes back every row.
 */
#[DbIsolation(true)]
#[Config(ObservationSettings::XML_PATH_KEEP_DAYS, '30')]
class SightingPruneTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'pruned_';
    private const STORE = 9501;

    public function testOldDayCountsAndPagesNotSeenForTheKeptDaysGoAndTheRestStays(): void
    {
        $observations = self::service(ObservationTableRows::class);
        $sightings = self::service(SightingTableRows::class);
        $id = $observations->insert(StorageKind::Cookie, self::PREFIX . 'track');
        $tooOld = $this->day(ObservationFlagsInterface::MAX_DAYS + 1);
        $oldest = $this->day(ObservationFlagsInterface::MAX_DAYS);
        $sightings->insertDay($id, $tooOld, self::STORE, 'before', 1);
        $sightings->insertDay($id, $oldest, self::STORE, 'before', 2);
        $sightings->insertPage($id, '/gone', 1, $this->day(31));
        $sightings->insertPage($id, '/kept', 1, $this->day(30));

        self::service(PrunerInterface::class)->prune();

        self::assertSame([$oldest . '|' . self::STORE . '|before' => 2], $sightings->days($id));
        self::assertSame(['/kept' => [1, $this->day(30)]], $sightings->pages($id));
        self::assertNotNull($observations->row(StorageKind::Cookie, self::PREFIX . 'track'));
    }

    /**
     * The UTC day the given days before today
     *
     * @param int $daysAgo
     * @return string
     */
    private function day(int $daysAgo): string
    {
        return gmdate('Y-m-d', time() - $daysAgo * 86400);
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
