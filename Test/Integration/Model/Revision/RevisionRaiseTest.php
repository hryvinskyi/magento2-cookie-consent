<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;
use Hryvinskyi\CookieConsent\Api\RevisionRaiseInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Revision;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A raise from a seen revision and a revision's date, through the real container and the revision table
 *
 * The table's identity counter only goes up, also across rolled-back test transactions, so a test cannot set the
 * history to a fixed number and know the next one the table hands out. It raises once first instead: the number that
 * raise was given is the counter's latest, so the number a later plain raise is given shows whether claiming an
 * exact number moved the counter past it.
 */
#[DbIsolation(true)]
class RevisionRaiseTest extends TestCase
{
    public function testTheSameRaiseTwiceRaisesOnceAndAPlainRaiseIsGivenTheNumberAfterTheClaim(): void
    {
        $seen = $this->revision()->raise(RevisionCause::Manual, 'Base');

        $first = $this->raise()->raiseFrom($seen, RevisionCause::Manual, ' Ask again ');
        $second = $this->raise()->raiseFrom($seen, RevisionCause::Manual, 'Ask again');
        $after = $this->revision()->raise(RevisionCause::CategoryAdded, 'own');

        $this->assertResult($seen + 1, true, $first);
        $this->assertResult($seen + 1, false, $second);
        self::assertSame($seen + 2, $after, 'The claimed number did not move the identity counter past it.');
        self::assertSame(
            [
                ['revision' => $seen + 1, 'cause' => 'manual', 'detail' => 'Ask again'],
                ['revision' => $seen + 2, 'cause' => 'category_added', 'detail' => 'own'],
            ],
            $this->rows()->above($seen)
        );
    }

    public function testFromARevisionThatIsNoLongerCurrentNothingIsWritten(): void
    {
        $seen = $this->revision()->current();
        $current = $this->revision()->raise(RevisionCause::Manual, 'Someone else');

        $result = $this->raise()->raiseFrom($seen, RevisionCause::Manual, 'Mine');

        $this->assertResult($current, false, $result);
        self::assertSame(
            [['revision' => $current, 'cause' => 'manual', 'detail' => 'Someone else']],
            $this->rows()->above($seen)
        );
    }

    public function testARevisionAboveTheCurrentOneIsRefusedAndWritesNothing(): void
    {
        $before = $this->rows()->all();

        try {
            $this->raise()->raiseFrom($this->revision()->current() + 1, RevisionCause::Manual);
            self::fail('A revision that never existed was raised from.');
        } catch (InvalidRevisionException $exception) {
            self::assertSame(InvalidRevisionReason::UnknownRevision, $exception->getReason());
        }

        self::assertSame($before, $this->rows()->all());
    }

    public function testTheCurrentRevisionIsDatedWhenItsRowWasWrittenInUtc(): void
    {
        $current = $this->revision()->raise(RevisionCause::Manual, 'Dated');

        $date = $this->dates()->raisedAt($current);

        self::assertNotNull($date);
        self::assertSame('+00:00', $date->getTimezone()->getName());
        self::assertSame($this->storedSeconds($current), $date->getTimestamp());
    }

    public function testAGapInTheHistoryHasNoDate(): void
    {
        $gap = $this->revision()->raise(RevisionCause::Manual, 'Removed');
        $kept = $this->revision()->raise(RevisionCause::Manual, 'Kept');
        $this->rows()->connection()->delete($this->table(), [Revision::REVISION . ' = ?' => $gap]);

        self::assertNull($this->dates()->raisedAt($gap));
        self::assertNotNull($this->dates()->raisedAt($kept));
        self::assertNull($this->dates()->raisedAt($kept + 1000));
    }

    private function assertResult(int $revision, bool $raised, RevisionRaiseResultInterface $result): void
    {
        self::assertSame(
            ['revision' => $revision, 'raised' => $raised],
            ['revision' => $result->getRevision(), 'raised' => $result->isRaised()]
        );
    }

    /**
     * The revision's created_at as the database counts it in unix seconds
     */
    private function storedSeconds(int $revision): int
    {
        $connection = $this->rows()->connection();
        $seconds = $connection->fetchOne(
            $connection->select()
                ->from($this->table(), ['UNIX_TIMESTAMP(' . Revision::CREATED_AT . ')'])
                ->where(Revision::REVISION . ' = ?', $revision)
        );
        self::assertIsNumeric($seconds);

        return (int) $seconds;
    }

    /**
     * The revision table's name, with the installation's prefix
     */
    private function table(): string
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource->getTableName(Revision::TABLE);
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = Bootstrap::getObjectManager()->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function raise(): RevisionRaiseInterface
    {
        $raise = Bootstrap::getObjectManager()->get(RevisionRaiseInterface::class);
        self::assertInstanceOf(RevisionRaiseInterface::class, $raise);

        return $raise;
    }

    private function dates(): RevisionDateInterface
    {
        $dates = Bootstrap::getObjectManager()->get(RevisionDateInterface::class);
        self::assertInstanceOf(RevisionDateInterface::class, $dates);

        return $dates;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = Bootstrap::getObjectManager()->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
