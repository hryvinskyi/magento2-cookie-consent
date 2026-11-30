<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Export\ExportFilters;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\RecordQueryFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The filters survive the trip through JSON without the cursor and page size; anything else stored is refused
 */
class ExportFiltersTest extends TestCase
{
    public function testTheFiltersComeBackAndTheCursorIsTheOneGiven(): void
    {
        $filters = new ExportFilters(new RecordQueryFactoryFake());
        $json = $filters->encode(new RecordQuery(12, true, 100, 200, 3, 40, DecisionMethod::RejectAll));

        $query = $filters->decode($json, 9);

        self::assertSame('{"from":100,"to":200,"store":3,"method":"reject_all","test":true}', $json);
        self::assertSame(100, $query->getFrom());
        self::assertSame(200, $query->getTo());
        self::assertSame(3, $query->getStoreId());
        self::assertSame(DecisionMethod::RejectAll, $query->getMethod());
        self::assertTrue($query->includesTest());
        self::assertSame(9, $query->getBefore());
    }

    public function testFiltersLeftOutStayLeftOut(): void
    {
        $filters = new ExportFilters(new RecordQueryFactoryFake());

        $query = $filters->decode($filters->encode(new RecordQuery(1)));

        self::assertNull($query->getFrom());
        self::assertNull($query->getTo());
        self::assertNull($query->getStoreId());
        self::assertNull($query->getMethod());
        self::assertFalse($query->includesTest());
        self::assertNull($query->getBefore());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function broken(): array
    {
        return [
            'not JSON' => ['{'],
            'not an object' => ['"x"'],
            'no test flag' => ['{"from":null}'],
            'a time as text' => ['{"from":"1","test":false}'],
            'an unknown method' => ['{"method":"maybe","test":false}'],
            'a store out of range' => ['{"store":70000,"test":false}'],
            'nested too deep' => ['{"from":{"a":1},"test":false}'],
        ];
    }

    #[DataProvider('broken')]
    public function testBrokenFiltersAreRefused(string $json): void
    {
        $this->expectException(\UnexpectedValueException::class);

        (new ExportFilters(new RecordQueryFactoryFake()))->decode($json);
    }
}
