<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Record\ConsentHistoryErasure;
use Hryvinskyi\CookieConsent\Model\Record\RecordChainWalker;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\RecordChainRowsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Erasing a consent id's history: the whole chain to both ends in one transaction, a branch not followed, a cycle
 * stopped, a history past the bound refused with nothing deleted, and the count always what the erasure deletes
 */
class ConsentHistoryErasureTest extends TestCase
{
    /**
     * @var RecordChainRowsFake
     */
    private RecordChainRowsFake $rows;

    protected function setUp(): void
    {
        $this->rows = new RecordChainRowsFake();
    }

    public function testTheWholeChainIsErasedFromItsMiddleRecord(): void
    {
        $this->chainOf(3);
        $unrelated = $this->rows->add(Ids::of(50));

        self::assertSame(3, $this->erasure()->erase(Ids::of(2)));
        self::assertSame([$unrelated => Ids::of(50)], $this->rows->consentIds());
        self::assertSame(['open', 'commit'], $this->rows->transaction);
    }

    public function testEveryReadOfTheErasureLocks(): void
    {
        $this->chainOf(3);

        $this->erasure()->erase(Ids::of(2));

        self::assertSame(0, $this->rows->plainReads);
        self::assertGreaterThan(0, $this->rows->locks);
    }

    public function testALaterClaimantOfARecordOfTheChainStays(): void
    {
        $this->chainOf(3);
        $forged = $this->rows->add(Ids::of(4), Ids::of(1));

        self::assertSame(3, $this->erasure()->erase(Ids::of(2)));
        self::assertSame([$forged => Ids::of(4)], $this->rows->consentIds());
    }

    public function testACycleIsErasedOnceAndTheWalkEnds(): void
    {
        $this->rows->add(Ids::of(1), Ids::of(3));
        $this->rows->add(Ids::of(2), Ids::of(1));
        $this->rows->add(Ids::of(3), Ids::of(2));

        self::assertSame(3, $this->erasure()->erase(Ids::of(1)));
        self::assertSame([], $this->rows->rows);
    }

    public function testAnUpperCaseIdIsLoweredFirst(): void
    {
        $this->chainOf(2);

        self::assertSame(2, $this->erasure()->count(strtoupper(Ids::of(1))));
        self::assertSame(2, $this->erasure()->erase(strtoupper(Ids::of(1))));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function idsWithoutRecords(): array
    {
        return [
            'an empty id' => [''],
            'an id that is no UUID' => ['visitor-42'],
            'a UUID of another version' => ['3f2b8a5e-9c1d-1e7a-b1f0-000000000001'],
            'a well-formed id nobody recorded' => [Ids::of(77)],
        ];
    }

    #[DataProvider('idsWithoutRecords')]
    public function testAnIdWithoutRecordsCountsAndErasesNothing(string $consentId): void
    {
        $this->chainOf(2);

        self::assertSame(0, $this->erasure()->count($consentId));
        self::assertSame(0, $this->erasure()->erase($consentId));
        self::assertCount(2, $this->rows->rows);
        self::assertSame([], $this->rows->deleteBatches);
    }

    public function testErasingAgainIsHarmless(): void
    {
        $this->chainOf(3);
        $this->erasure()->erase(Ids::of(3));

        self::assertSame(0, $this->erasure()->erase(Ids::of(3)));
        self::assertSame(0, $this->erasure()->erase(Ids::of(1)));
    }

    public function testTheCountIsWhatTheErasureDeletes(): void
    {
        $this->chainOf(7);
        $this->rows->add(Ids::of(20), Ids::of(3));
        $this->rows->add(Ids::of(50));

        $count = $this->erasure()->count(Ids::of(4));

        self::assertSame(7, $count);
        self::assertSame($count, $this->erasure()->erase(Ids::of(4)));
    }

    public function testTheCountLocksNothingAndOpensNoTransaction(): void
    {
        $this->chainOf(3);

        $this->erasure()->count(Ids::of(2));

        self::assertSame(0, $this->rows->locks);
        self::assertSame([], $this->rows->transaction);
    }

    public function testAHistoryOfExactlyTheBoundIsErased(): void
    {
        $this->chainOf(5);

        self::assertSame(5, $this->erasure(5)->count(Ids::of(3)));
        self::assertSame(5, $this->erasure(5)->erase(Ids::of(3)));
    }

    public function testAHistoryPastTheBoundIsRefusedAndNothingIsDeleted(): void
    {
        $this->chainOf(6);

        try {
            $this->erasure(5)->erase(Ids::of(3));
            self::fail('The history was erased.');
        } catch (HistoryTooLongException $e) {
            self::assertSame(5, $e->getBound());
            self::assertStringNotContainsString(Ids::of(3), $e->getMessage(), 'No consent id in the message.');
        }
        self::assertCount(6, $this->rows->rows);
        self::assertSame([], $this->rows->deleteBatches);
        self::assertSame(['open', 'rollback'], $this->rows->transaction);
    }

    public function testTheCountOfAHistoryPastTheBoundIsRefusedToo(): void
    {
        $this->chainOf(6);

        $this->expectException(HistoryTooLongException::class);

        $this->erasure(5)->count(Ids::of(6));
    }

    public function testTheRecordsGoInBatchesOfFiveHundredByRecordId(): void
    {
        $ids = $this->chainOf(1201);

        self::assertSame(1201, $this->erasure()->erase(Ids::of(600)));
        self::assertSame([500, 500, 201], array_map('count', $this->rows->deleteBatches));
        self::assertSame($ids, array_merge(...$this->rows->deleteBatches));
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

    private function erasure(int $bound = ConsentHistoryErasure::BOUND): ConsentHistoryErasure
    {
        return new ConsentHistoryErasure(
            new ConsentIdGrammar(),
            new RecordChainWalker($this->rows, new RecordChainFactoryFake()),
            $this->rows,
            $bound
        );
    }
}
