<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Record\RecordChainWalker;
use Hryvinskyi\CookieConsent\Model\Record\RecordHistory;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowMapper;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * The history of a consent id as records, oldest first, fifty each way at most, without locks
 */
class RecordHistoryTest extends TestCase
{
    /**
     * @var RecordChainRowsFake
     */
    private RecordChainRowsFake $rows;

    protected function setUp(): void
    {
        $this->rows = new RecordChainRowsFake();
    }

    public function testTheHistoryIsTheChainsRecordsOldestFirst(): void
    {
        $this->chainOf(3);

        $history = $this->history()->chainOf(Ids::of(2));

        self::assertSame([Ids::of(1), Ids::of(2), Ids::of(3)], $this->consentIds($history));
    }

    public function testAnUpperCaseIdIsLoweredFirst(): void
    {
        $this->chainOf(2);

        self::assertCount(2, $this->history()->chainOf(strtoupper(Ids::of(1))));
    }

    public function testAMalformedIdHasNoHistoryAndAsksNothing(): void
    {
        $this->chainOf(2);

        self::assertSame([], $this->history()->chainOf('3f2b8a5e-9c1d-1e7a-b1f0-000000000001'));
        self::assertSame([], $this->history()->chainOf('visitor-42'));
        self::assertSame(0, $this->rows->plainReads + $this->rows->locks);
    }

    public function testAnIdNobodyRecordedHasNoHistory(): void
    {
        self::assertSame([], $this->history()->chainOf(Ids::of(5)));
    }

    public function testATestModeRecordIsInTheHistoryAndSaysSo(): void
    {
        $this->rows->add(Ids::of(1), null, 1);

        $history = $this->history()->chainOf(Ids::of(1));

        self::assertCount(1, $history);
        self::assertTrue($history[0]->isTest());
    }

    public function testFiftyRecordsAreFollowedEachWayAtMost(): void
    {
        $this->chainOf(120);

        $history = $this->consentIds($this->history()->chainOf(Ids::of(60)));

        self::assertCount(101, $history);
        self::assertSame(Ids::of(10), $history[0]);
        self::assertSame(Ids::of(110), $history[100]);
    }

    public function testTheHistoryLocksNothing(): void
    {
        $this->chainOf(3);

        $this->history()->chainOf(Ids::of(2));

        self::assertSame(0, $this->rows->locks);
    }

    /**
     * @param list<ConsentRecordInterface> $records
     * @return list<string>
     */
    private function consentIds(array $records): array
    {
        return array_map(static fn (ConsentRecordInterface $record): string => $record->getConsentId(), $records);
    }

    private function chainOf(int $length): void
    {
        for ($number = 1; $number <= $length; ++$number) {
            $this->rows->add(Ids::of($number), $number === 1 ? null : Ids::of($number - 1));
        }
    }

    private function history(): RecordHistory
    {
        return new RecordHistory(
            new ConsentIdGrammar(),
            new RecordChainWalker($this->rows, new RecordChainFactoryFake()),
            $this->rows,
            new RecordRowMapper(new ConsentRecordFactoryFake())
        );
    }
}
