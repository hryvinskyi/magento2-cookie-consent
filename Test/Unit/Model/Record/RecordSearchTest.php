<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowMapper;
use Hryvinskyi\CookieConsent\Model\Record\RecordSearch;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Search\Fake\RecordPageFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Search\Fake\RecordSearchRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * A record search page: newest first, the next page's cursor while more records match, and a count capped
 */
class RecordSearchTest extends TestCase
{
    /**
     * @var RecordChainRowsFake
     */
    private RecordChainRowsFake $rows;

    protected function setUp(): void
    {
        $this->rows = new RecordChainRowsFake();
        for ($number = 1; $number <= 7; ++$number) {
            $this->rows->add(Ids::of($number));
        }
    }

    public function testThePageHoldsTheNewestRecordsAndTheCursorOfTheNext(): void
    {
        $searchRows = new RecordSearchRowsFake([1, 2, 3, 4, 5, 6, 7]);

        $page = $this->search($searchRows)->search(new RecordQuery(3));

        self::assertSame([Ids::of(7), Ids::of(6), Ids::of(5)], $this->consentIds($page));
        self::assertSame(5, $page->getNextBefore());
        self::assertSame(7, $page->getTotal());
        self::assertFalse($page->isTotalCapped());
        self::assertSame([4], $searchRows->idLimits, 'One id more than the page holds is asked for.');
    }

    public function testTheCursorAsksForTheNextOlderPage(): void
    {
        $page = $this->search(new RecordSearchRowsFake([1, 2, 3, 4, 5, 6, 7]))->search(new RecordQuery(3, before: 5));

        self::assertSame([Ids::of(4), Ids::of(3), Ids::of(2)], $this->consentIds($page));
        self::assertSame(2, $page->getNextBefore());
    }

    public function testThePageThatEndsTheRecordsHasNoCursor(): void
    {
        $page = $this->search(new RecordSearchRowsFake([1, 2, 3, 4, 5, 6, 7]))->search(new RecordQuery(3, before: 4));

        self::assertSame([Ids::of(3), Ids::of(2), Ids::of(1)], $this->consentIds($page));
        self::assertNull($page->getNextBefore());
    }

    public function testNoMatchIsAnEmptyLastPage(): void
    {
        $page = $this->search(new RecordSearchRowsFake([]))->search(new RecordQuery(12));

        self::assertSame([], $page->getRecords());
        self::assertNull($page->getNextBefore());
        self::assertSame(0, $page->getTotal());
    }

    public function testACountAtTheCapIsExact(): void
    {
        $searchRows = new RecordSearchRowsFake([7], 5);

        $page = $this->search($searchRows, 5)->search(new RecordQuery(12));

        self::assertSame(5, $page->getTotal());
        self::assertFalse($page->isTotalCapped());
        self::assertSame([6], $searchRows->countLimits, 'The count reads one row past the cap, never more.');
    }

    public function testACountPastTheCapHoldsTheCapAndSaysSo(): void
    {
        $page = $this->search(new RecordSearchRowsFake([7], 900), 5)->search(new RecordQuery(12));

        self::assertSame(5, $page->getTotal());
        self::assertTrue($page->isTotalCapped());
    }

    public function testTheCapIsAHundredThousandByDefault(): void
    {
        $searchRows = new RecordSearchRowsFake([7], 250000);

        $page = $this->search($searchRows)->search(new RecordQuery(12));

        self::assertSame(100000, $page->getTotal());
        self::assertTrue($page->isTotalCapped());
        self::assertSame([100001], $searchRows->countLimits);
    }

    /**
     * @param RecordPageInterface $page
     * @return list<string>
     */
    private function consentIds(RecordPageInterface $page): array
    {
        return array_map(
            static fn (ConsentRecordInterface $record): string => $record->getConsentId(),
            $page->getRecords()
        );
    }

    private function search(RecordSearchRowsFake $searchRows, int $cap = RecordSearch::COUNT_CAP): RecordSearch
    {
        return new RecordSearch(
            $searchRows,
            $this->rows,
            new RecordRowMapper(new ConsentRecordFactoryFake()),
            new RecordPageFactoryFake(),
            $cap
        );
    }
}
