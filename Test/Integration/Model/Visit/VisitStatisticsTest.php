<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Visit;

use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\Visit\VisitLedgerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The published visit statistics through the real container over the real table: counts added by the real ledger
 * — adding up on one key, per store and summed over the stores — read back per day and per store, an empty range,
 * and a range that spans too many days refused
 *
 * The rows lie in 2001, a year no real visit was counted in, under store ids the tests choose (the table has no
 * foreign key), and the isolating transaction takes them back.
 */
#[AppArea('global')]
#[DbIsolation(true)]
class VisitStatisticsTest extends TestCase
{
    private const STORE = 9101;
    private const OTHER_STORE = 9102;

    protected function setUp(): void
    {
        $ledger = self::service(VisitLedgerInterface::class);
        $ledger->add('2001-03-01', self::STORE, VisitKind::Asked, 10);
        $ledger->add('2001-03-01', self::STORE, VisitKind::Asked, 10);
        $ledger->add('2001-03-01', self::STORE, VisitKind::Returning, 30);
        $ledger->add('2001-03-01', self::OTHER_STORE, VisitKind::Asked, 5);
        $ledger->add('2001-03-03', self::OTHER_STORE, VisitKind::Signal, 100);
    }

    public function testTheVisitsOfOneStorePerDayAddUpOnTheirKey(): void
    {
        self::assertSame(
            ['2001-03-01' => ['asked' => 20, 'returning' => 30]],
            $this->statistics()->visitsPerDay('2001-03-01', '2001-03-03', self::STORE)
        );
    }

    public function testTheVisitsOfEveryStorePerDayAreSummed(): void
    {
        self::assertSame(
            [
                '2001-03-01' => ['asked' => 25, 'returning' => 30],
                '2001-03-03' => ['signal' => 100],
            ],
            $this->statistics()->visitsPerDay('2001-03-01', '2001-03-03')
        );
    }

    public function testTheVisitsPerStoreAreSummedOverTheRange(): void
    {
        self::assertSame(
            [
                self::STORE => ['asked' => 20, 'returning' => 30],
                self::OTHER_STORE => ['asked' => 5, 'signal' => 100],
            ],
            $this->ours($this->statistics()->visitsPerStore('2001-03-01', '2001-03-03'))
        );
    }

    public function testARangeWithoutCountsAnswersNothing(): void
    {
        self::assertSame([], $this->statistics()->visitsPerDay('2001-03-02', '2001-03-02'));
        self::assertSame(
            [],
            $this->ours($this->statistics()->visitsPerStore('2001-03-02', '2001-03-02'))
        );
    }

    public function testARangeOfMoreThan366DaysIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->statistics()->visitsPerStore('2001-01-01', '2002-01-03');
    }

    /**
     * The entries of the stores the test wrote
     *
     * @param array<int, array<string, int>> $byStore
     * @return array<int, array<string, int>>
     */
    private function ours(array $byStore): array
    {
        return array_intersect_key($byStore, [self::STORE => true, self::OTHER_STORE => true]);
    }

    private function statistics(): VisitStatisticsInterface
    {
        return self::service(VisitStatisticsInterface::class);
    }

    /**
     * A shared instance from the container, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
