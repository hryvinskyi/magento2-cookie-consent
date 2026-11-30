<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics;

use Hryvinskyi\CookieConsent\Model\Statistics\Tally;
use PHPUnit\Framework\TestCase;

/**
 * Records group into decisions per UTC day, store and method, and grants per UTC day, store and category
 */
class TallyTest extends TestCase
{
    /** 2026-11-13 00:00:00 UTC */
    private const MIDNIGHT = 1794528000;

    public function testRecordsOfTwoDaysAndTwoStoresGroupIntoBothSetsOfIncrements(): void
    {
        $increments = (new Tally())->of([
            $this->record(1, self::MIDNIGHT - 1, 'accept_all', 'necessary-preferences-statistics-marketing', 1),
            $this->record(2, self::MIDNIGHT - 3600, 'reject_all', 'necessary', 1),
            $this->record(3, self::MIDNIGHT, 'accept_all', 'necessary-preferences-statistics-marketing', 1),
            $this->record(4, self::MIDNIGHT + 60, 'custom', 'necessary-statistics', 2),
            $this->record(5, self::MIDNIGHT + 120, 'accept_all', 'necessary-preferences-statistics-marketing', 1),
            $this->record(6, self::MIDNIGHT + 180, 'custom', 'statistics-necessary', 2),
        ]);

        self::assertSame(
            [
                ['day' => '2026-11-12', 'store_id' => 1, 'method' => 'accept_all', 'count' => 1],
                ['day' => '2026-11-12', 'store_id' => 1, 'method' => 'reject_all', 'count' => 1],
                ['day' => '2026-11-13', 'store_id' => 1, 'method' => 'accept_all', 'count' => 2],
                ['day' => '2026-11-13', 'store_id' => 2, 'method' => 'custom', 'count' => 2],
            ],
            $increments['decisions']
        );
        self::assertSame(
            [
                ['day' => '2026-11-12', 'store_id' => 1, 'category_code' => 'necessary', 'count' => 2],
                ['day' => '2026-11-12', 'store_id' => 1, 'category_code' => 'preferences', 'count' => 1],
                ['day' => '2026-11-12', 'store_id' => 1, 'category_code' => 'statistics', 'count' => 1],
                ['day' => '2026-11-12', 'store_id' => 1, 'category_code' => 'marketing', 'count' => 1],
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'necessary', 'count' => 2],
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'preferences', 'count' => 2],
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'statistics', 'count' => 2],
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'marketing', 'count' => 2],
                ['day' => '2026-11-13', 'store_id' => 2, 'category_code' => 'necessary', 'count' => 2],
                ['day' => '2026-11-13', 'store_id' => 2, 'category_code' => 'statistics', 'count' => 2],
            ],
            $increments['grants']
        );
    }

    public function testTheDayIsTheUtcDateWhateverThePhpTimeZone(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('Pacific/Kiritimati');
        try {
            $increments = (new Tally())->of([$this->record(1, self::MIDNIGHT - 1, 'reject_all', 'necessary', 3)]);
        } finally {
            date_default_timezone_set($zone);
        }

        self::assertSame('2026-11-12', $increments['decisions'][0]['day']);
        self::assertSame('2026-11-12', $increments['grants'][0]['day']);
    }

    public function testACodeTheListRepeatsIsGrantedOnceAndAnEmptyListGrantsNothing(): void
    {
        $increments = (new Tally())->of([
            $this->record(1, self::MIDNIGHT, 'custom', 'necessary-statistics-statistics', 1),
            $this->record(2, self::MIDNIGHT, 'withdraw', '', 1),
        ]);

        self::assertSame(
            [
                ['day' => '2026-11-13', 'store_id' => 1, 'method' => 'custom', 'count' => 1],
                ['day' => '2026-11-13', 'store_id' => 1, 'method' => 'withdraw', 'count' => 1],
            ],
            $increments['decisions']
        );
        self::assertSame(
            [
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'necessary', 'count' => 1],
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'statistics', 'count' => 1],
            ],
            $increments['grants']
        );
    }

    public function testAWithdrawalOrAPrivacySignalIsCountedAsADecisionAndGrantsNothing(): void
    {
        $increments = (new Tally())->of([
            $this->record(1, self::MIDNIGHT, 'custom', 'necessary-statistics', 1),
            $this->record(2, self::MIDNIGHT, 'withdraw', 'necessary-statistics-marketing', 1),
            $this->record(3, self::MIDNIGHT, 'gpc', 'necessary-statistics', 1),
            $this->record(4, self::MIDNIGHT, 'a_later_method', 'necessary-statistics', 1),
        ]);

        self::assertSame(
            ['custom', 'withdraw', 'gpc', 'a_later_method'],
            array_column($increments['decisions'], 'method')
        );
        self::assertSame(
            [
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'necessary', 'count' => 1],
                ['day' => '2026-11-13', 'store_id' => 1, 'category_code' => 'statistics', 'count' => 1],
            ],
            $increments['grants'],
            'only the decision with a choice grants'
        );
    }

    public function testNoRecordsAddNothing(): void
    {
        self::assertSame(['decisions' => [], 'grants' => []], (new Tally())->of([]));
    }

    /**
     * @return array{
     *     record_id: int, store_id: int, method: string, granted_codes: string, recorded_at: int, is_test: bool
     * }
     */
    private function record(int $id, int $recordedAt, string $method, string $codes, int $storeId): array
    {
        return [
            'record_id' => $id,
            'store_id' => $storeId,
            'method' => $method,
            'granted_codes' => $codes,
            'recorded_at' => $recordedAt,
            'is_test' => false,
        ];
    }
}
