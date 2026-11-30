<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Model\Export\SearchRecordBatches;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowMapper;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordQuery;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Search\Fake\RecordSearchRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * A batch is the search's keyset below the cursor at the batch's size, newest first, and never counts
 */
class SearchRecordBatchesTest extends TestCase
{
    public function testABatchIsTheNewestRecordsBelowTheCursorAtTheBatchSize(): void
    {
        $rows = new RecordChainRowsFake();
        for ($number = 1; $number <= 5; ++$number) {
            $rows->add(Ids::of($number));
        }
        $searchRows = new RecordSearchRowsFake([1, 2, 3, 4, 5]);

        $batch = $this->batches($searchRows, $rows)->batch(new RecordQuery(50, before: 5), 3);

        self::assertSame([Ids::of(4), Ids::of(3), Ids::of(2)], $this->consentIds($batch['records']));
        self::assertSame(2, $batch['last']);
        self::assertSame([3], $searchRows->idLimits, 'The batch size counts, not the page size.');
        self::assertSame([], $searchRows->countLimits, 'A batch never counts.');
    }

    public function testARecordErasedMeanwhileIsLeftOutAndStillMovesTheCursor(): void
    {
        $rows = new RecordChainRowsFake();
        $rows->add(Ids::of(1));
        $rows->add(Ids::of(2));

        $batch = $this->batches(new RecordSearchRowsFake([1, 2, 3]), $rows)->batch(new RecordQuery(50), 5);

        self::assertSame([Ids::of(2), Ids::of(1)], $this->consentIds($batch['records']));
        self::assertSame(1, $batch['last']);

        $erased = $this->batches(new RecordSearchRowsFake([3]), $rows)->batch(new RecordQuery(50), 5);
        self::assertSame([], $erased['records']);
        self::assertSame(3, $erased['last'], 'An erased record still moves the cursor, so the walk goes on.');
    }

    public function testNothingBelowTheCursorHasNoCursor(): void
    {
        $batch = $this->batches(new RecordSearchRowsFake([4]), new RecordChainRowsFake())
            ->batch(new RecordQuery(50, before: 4), 5);

        self::assertSame(['records' => [], 'last' => null], $batch);
    }

    public function testAnEmptyBatchSizeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->batches(new RecordSearchRowsFake(), new RecordChainRowsFake())->batch(new RecordQuery(50), 0);
    }

    private function batches(RecordSearchRowsFake $searchRows, RecordChainRowsFake $rows): SearchRecordBatches
    {
        return new SearchRecordBatches($searchRows, $rows, new RecordRowMapper(new ConsentRecordFactoryFake()));
    }

    /**
     * @param list<ConsentRecordInterface> $records
     * @return list<string>
     */
    private function consentIds(array $records): array
    {
        return array_map(static fn (ConsentRecordInterface $record): string => $record->getConsentId(), $records);
    }
}
