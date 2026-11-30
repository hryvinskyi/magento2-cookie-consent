<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Search;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A record search query: what it holds, its defaults, and the values it refuses
 */
class RecordQueryTest extends TestCase
{
    public function testAQueryHoldsWhatItWasGiven(): void
    {
        $query = new RecordQuery(12, true, 1794528000, 1795132800, 2, 4711, DecisionMethod::Withdraw);

        self::assertSame(12, $query->getLimit());
        self::assertTrue($query->includesTest());
        self::assertSame(1794528000, $query->getFrom());
        self::assertSame(1795132800, $query->getTo());
        self::assertSame(2, $query->getStoreId());
        self::assertSame(4711, $query->getBefore());
        self::assertSame(DecisionMethod::Withdraw, $query->getMethod());
    }

    public function testAQueryWithOnlyALimitMatchesEveryRecordButTestOnesFromTheNewest(): void
    {
        $query = new RecordQuery(50);

        self::assertFalse($query->includesTest());
        self::assertNull($query->getFrom());
        self::assertNull($query->getTo());
        self::assertNull($query->getStoreId());
        self::assertNull($query->getMethod());
        self::assertNull($query->getBefore());
    }

    /**
     * @return array<string, array{int, int|null, int|null, int|null, int|null}>
     */
    public static function refused(): array
    {
        return [
            'a limit of zero' => [0, null, null, null, null],
            'a limit past fifty' => [51, null, null, null, null],
            'a negative start' => [12, -1, null, null, null],
            'a negative end' => [12, null, -1, null, null],
            'a negative store id' => [12, null, null, -1, null],
            'a store id past the column' => [12, null, null, 65536, null],
            'a cursor of zero' => [12, null, null, null, 0],
        ];
    }

    #[DataProvider('refused')]
    public function testAValueOutsideItsRangeIsRefused(
        int $limit,
        ?int $from,
        ?int $to,
        ?int $storeId,
        ?int $before
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        new RecordQuery($limit, false, $from, $to, $storeId, $before);
    }
}
