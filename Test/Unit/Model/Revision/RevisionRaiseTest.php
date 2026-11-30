<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Model\Revision\PolicyRevision;
use Hryvinskyi\CookieConsent\Model\Revision\RevisionRaiseResult;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyChangeFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RevisionHistoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RevisionRaiseResultFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A raise from a seen revision raises once from the current revision, answers without writing once the revision is
 * past it, refuses a revision that never existed, and checks the cause, the detail and the limit as a plain raise
 */
class RevisionRaiseTest extends TestCase
{
    public function testFromTheCurrentRevisionItClaimsTheNextNumberOnce(): void
    {
        $history = RevisionHistoryFake::holding([1, 3], 40);
        $change = new PolicyChangeFake();

        $result = $this->revision($history, $change)->raiseFrom(3, RevisionCause::Manual, ' Texts reviewed ');

        $this->assertResult(4, true, $result);
        self::assertSame(['cause' => RevisionCause::Manual, 'detail' => 'Texts reviewed'], $history->rows[4]);
        self::assertCount(3, $history->rows);
        self::assertSame([[]], $change->announced);
    }

    public function testFromARevisionThatIsNoLongerCurrentItWritesNothing(): void
    {
        $history = RevisionHistoryFake::holding([1, 3, 4]);
        $change = new PolicyChangeFake();
        $before = $history->rows;

        $result = $this->revision($history, $change)->raiseFrom(3, RevisionCause::Manual);

        $this->assertResult(4, false, $result);
        self::assertSame($before, $history->rows);
        self::assertSame([], $change->announced);
    }

    public function testTheSameRaiseTwiceRaisesOnce(): void
    {
        $history = RevisionHistoryFake::holding([1, 3]);
        $revision = $this->revision($history);

        $this->assertResult(4, true, $revision->raiseFrom(3, RevisionCause::CategoryAdded, 'own'));
        $this->assertResult(4, false, $revision->raiseFrom(3, RevisionCause::CategoryAdded, 'own'));
        self::assertCount(3, $history->rows);
    }

    public function testAClaimAnotherCallWonFirstAnswersNotRaisedWithItsNumber(): void
    {
        $history = RevisionHistoryFake::holding([1, 3]);
        $history->claimedByOthers = [4];
        $change = new PolicyChangeFake();

        $result = $this->revision($history, $change)->raiseFrom(3, RevisionCause::Manual, 'Mine');

        $this->assertResult(4, false, $result);
        self::assertSame('another caller', $history->rows[4]['detail']);
        self::assertSame([], $change->announced);
    }

    public function testOnAnEmptyHistoryTheBaseRowIsWrittenFirstAndTheRaiseYieldsTwo(): void
    {
        $history = new RevisionHistoryFake();

        $result = $this->revision($history)->raiseFrom(1, RevisionCause::Manual);

        $this->assertResult(2, true, $result);
        self::assertSame(
            [
                1 => ['cause' => RevisionCause::Installed, 'detail' => ''],
                2 => ['cause' => RevisionCause::Manual, 'detail' => ''],
            ],
            $history->rows
        );
    }

    public function testTheRevisionBelowTheLimitCanStillBeRaisedToIt(): void
    {
        $history = RevisionHistoryFake::holding([1, 999999998]);

        $this->assertResult(999999999, true, $this->revision($history)->raiseFrom(999999998, RevisionCause::Manual));
    }

    #[DataProvider('refusedRaises')]
    public function testARefusedRaiseWritesAndAnnouncesNothing(
        InvalidRevisionReason $reason,
        int $seen,
        RevisionCause $cause,
        string $detail,
        RevisionHistoryFake $history
    ): void {
        $before = $history->rows;
        $change = new PolicyChangeFake();

        try {
            $this->revision($history, $change)->raiseFrom($seen, $cause, $detail);
            self::fail('The raise was not refused.');
        } catch (InvalidRevisionException $exception) {
            self::assertSame($reason, $exception->getReason());
        }

        self::assertSame($before, $history->rows);
        self::assertSame([], $change->announced);
    }

    /**
     * @return array<string, array{InvalidRevisionReason, int, RevisionCause, string, RevisionHistoryFake}>
     */
    public static function refusedRaises(): array
    {
        $manual = RevisionCause::Manual;
        $unknown = InvalidRevisionReason::UnknownRevision;

        return [
            'a revision above the current one' => [$unknown, 5, $manual, '', RevisionHistoryFake::holding([1, 3])],
            'a revision above 1 on an empty history' => [$unknown, 2, $manual, '', new RevisionHistoryFake()],
            'revision 0' => [$unknown, 0, $manual, '', RevisionHistoryFake::holding([1, 3])],
            'a negative revision' => [$unknown, -3, $manual, '', RevisionHistoryFake::holding([1, 3])],
            'the installation\'s cause' => [
                InvalidRevisionReason::Cause,
                3,
                RevisionCause::Installed,
                '',
                RevisionHistoryFake::holding([1, 3]),
            ],
            'a detail of 256 characters' => [
                InvalidRevisionReason::Detail,
                3,
                $manual,
                str_repeat('d', 256),
                RevisionHistoryFake::holding([1, 3]),
            ],
            'a detail with a control character' => [
                InvalidRevisionReason::Detail,
                3,
                $manual,
                "own\tnote",
                RevisionHistoryFake::holding([1, 3]),
            ],
            'the detail before an unknown revision' => [
                InvalidRevisionReason::Detail,
                0,
                $manual,
                "own\xFF",
                RevisionHistoryFake::holding([1, 3]),
            ],
            'the cause before a revision that is past' => [
                InvalidRevisionReason::Cause,
                2,
                RevisionCause::Installed,
                '',
                RevisionHistoryFake::holding([1, 3]),
            ],
            'a revision of 999 999 999' => [
                InvalidRevisionReason::Exhausted,
                999999999,
                $manual,
                '',
                RevisionHistoryFake::holding([1, 999999999]),
            ],
        ];
    }

    public function testARaiseFromAPastRevisionAtTheLimitAnswersWithoutRefusing(): void
    {
        $history = RevisionHistoryFake::holding([1, 999999999]);

        $this->assertResult(999999999, false, $this->revision($history)->raiseFrom(4, RevisionCause::Manual));
    }

    public function testAnAnswerBelowRevisionOneCannotBeMade(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RevisionRaiseResult(0, false);
    }

    private function assertResult(int $revision, bool $raised, RevisionRaiseResultInterface $result): void
    {
        self::assertSame(['revision' => $revision, 'raised' => $raised], [
            'revision' => $result->getRevision(),
            'raised' => $result->isRaised(),
        ]);
    }

    private function revision(RevisionHistoryFake $history, ?PolicyChangeFake $change = null): PolicyRevision
    {
        return new PolicyRevision(
            $history,
            $change ?? new PolicyChangeFake(),
            new RevisionRaiseResultFactoryFake()
        );
    }
}
