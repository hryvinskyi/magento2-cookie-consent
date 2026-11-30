<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Model\Record\RecordChainWalker;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * Walking a consent id's history: back through the replaced consents, forward through the earliest claimant, within
 * the bounds given, stopping at a cycle
 */
class RecordChainWalkerTest extends TestCase
{
    /**
     * @var RecordChainRowsFake
     */
    private RecordChainRowsFake $rows;

    protected function setUp(): void
    {
        $this->rows = new RecordChainRowsFake();
    }

    public function testAnIdWithoutARecordHasAnEmptyChain(): void
    {
        $this->rows->add(Ids::of(1));

        $chain = $this->walker()->walk(Ids::of(9), 50, 101);

        self::assertSame([], $chain->getRecordIds());
        self::assertFalse($chain->isCut());
    }

    public function testARecordAloneIsAChainOfOne(): void
    {
        $id = $this->rows->add(Ids::of(1));

        self::assertSame([$id], $this->walker()->walk(Ids::of(1), 50, 101)->getRecordIds());
    }

    public function testTheWholeChainIsFoundFromItsMiddleOldestFirst(): void
    {
        [$first, $second, $third] = $this->chainOfThree();

        $chain = $this->walker()->walk(Ids::of(2), 50, 101);

        self::assertSame([$first, $second, $third], $chain->getRecordIds());
        self::assertFalse($chain->isCut());
    }

    public function testTheWholeChainIsFoundFromEitherEnd(): void
    {
        $ids = $this->chainOfThree();

        self::assertSame($ids, $this->walker()->walk(Ids::of(1), 50, 101)->getRecordIds());
        self::assertSame($ids, $this->walker()->walk(Ids::of(3), 50, 101)->getRecordIds());
    }

    public function testAReplacedConsentNobodyRecordedEndsTheWalkBack(): void
    {
        $id = $this->rows->add(Ids::of(2), Ids::of(1));

        self::assertSame([$id], $this->walker()->walk(Ids::of(2), 50, 101)->getRecordIds());
    }

    public function testOnlyTheEarliestOfTwoClaimantsIsFollowed(): void
    {
        [$first, $second, $third] = $this->chainOfThree();
        $this->rows->add(Ids::of(4), Ids::of(1));

        $chain = $this->walker()->walk(Ids::of(1), 50, 101);

        self::assertSame([$first, $second, $third], $chain->getRecordIds());
    }

    public function testTheLaterClaimantHasItsOwnChainBackToTheSharedPredecessor(): void
    {
        [$first] = $this->chainOfThree();
        $forged = $this->rows->add(Ids::of(4), Ids::of(1));

        self::assertSame([$first, $forged], $this->walker()->walk(Ids::of(4), 50, 101)->getRecordIds());
    }

    public function testACycleOfForgedIdsStopsAtTheFirstRepeat(): void
    {
        $a = $this->rows->add(Ids::of(1), Ids::of(3));
        $b = $this->rows->add(Ids::of(2), Ids::of(1));
        $c = $this->rows->add(Ids::of(3), Ids::of(2));

        $chain = $this->walker()->walk(Ids::of(2), 50, 101);

        self::assertSame([$c, $a, $b], $chain->getRecordIds());
        self::assertFalse($chain->isCut(), 'A cycle is the end of the history, not a bound.');
    }

    public function testARecordThatReplacesItselfIsAChainOfOne(): void
    {
        $id = $this->rows->add(Ids::of(1), Ids::of(1));

        self::assertSame([$id], $this->walker()->walk(Ids::of(1), 50, 101)->getRecordIds());
    }

    public function testTheBoundEachWayCutsBothSides(): void
    {
        $ids = $this->chainOf(9);

        $chain = $this->walker()->walk(Ids::of(5), 2, 101);

        self::assertSame(array_slice($ids, 2, 5), $chain->getRecordIds());
        self::assertTrue($chain->isCut());
    }

    public function testAChainExactlyAsLongAsTheBoundIsNotCut(): void
    {
        $ids = $this->chainOf(5);

        $chain = $this->walker()->walk(Ids::of(3), 2, 5);

        self::assertSame($ids, $chain->getRecordIds());
        self::assertFalse($chain->isCut());
    }

    public function testTheBoundInAllCutsAChainOneLonger(): void
    {
        $this->chainOf(6);

        $chain = $this->walker()->walk(Ids::of(3), 10, 5);

        self::assertSame(5, $chain->count());
        self::assertTrue($chain->isCut());
    }

    public function testTheBoundInAllIsSpentGoingBackFirst(): void
    {
        $ids = $this->chainOf(6);

        $chain = $this->walker()->walk(Ids::of(5), 10, 3);

        self::assertSame(array_slice($ids, 2, 3), $chain->getRecordIds());
        self::assertTrue($chain->isCut());
    }

    public function testALockingWalkLocksEveryRead(): void
    {
        $this->chainOfThree();

        $this->walker()->walk(Ids::of(2), 50, 101, true);

        self::assertSame(0, $this->rows->plainReads);
        self::assertGreaterThanOrEqual(4, $this->rows->locks, 'The record, its predecessor and the claimants.');
    }

    public function testAPlainWalkLocksNothing(): void
    {
        $this->chainOfThree();

        $this->walker()->walk(Ids::of(2), 50, 101);

        self::assertSame(0, $this->rows->locks);
    }

    /**
     * Three records, each replacing the one before
     *
     * @return list<int> their record ids, oldest first
     */
    private function chainOfThree(): array
    {
        return $this->chainOf(3);
    }

    /**
     * Records 1 to the length, each replacing the one before
     *
     * @param int $length
     * @return list<int> their record ids, oldest first
     */
    private function chainOf(int $length): array
    {
        $ids = [];
        for ($number = 1; $number <= $length; ++$number) {
            $ids[] = $this->rows->add(Ids::of($number), $number === 1 ? null : Ids::of($number - 1));
        }

        return $ids;
    }

    private function walker(): RecordChainWalker
    {
        return new RecordChainWalker($this->rows, new RecordChainFactoryFake());
    }
}
