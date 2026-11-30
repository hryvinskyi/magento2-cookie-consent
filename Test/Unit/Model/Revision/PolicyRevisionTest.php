<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Model\Revision\PolicyRevision;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyChangeFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RevisionHistoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RevisionRaiseResultFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The current revision, what a raise writes and returns and announces, and every raise it refuses without writing
 */
class PolicyRevisionTest extends TestCase
{
    public function testAnEmptyHistoryIsRevisionOne(): void
    {
        self::assertSame(1, $this->revision(new RevisionHistoryFake())->current());
    }

    public function testTheCurrentRevisionIsTheHighestRow(): void
    {
        self::assertSame(7, $this->revision(RevisionHistoryFake::holding([1, 7, 3]))->current());
    }

    public function testTheFirstRaiseOnAnEmptyHistoryWritesTheBaseRowAndYieldsTwo(): void
    {
        $history = new RevisionHistoryFake();
        $revision = $this->revision($history);

        self::assertSame(2, $revision->raise(RevisionCause::Manual, 'Policy rewritten'));
        self::assertSame(
            [
                1 => ['cause' => RevisionCause::Installed, 'detail' => ''],
                2 => ['cause' => RevisionCause::Manual, 'detail' => 'Policy rewritten'],
            ],
            $history->rows
        );
        self::assertSame(2, $revision->current());
    }

    public function testARaiseWritesOneRowWithItsCauseAndTheTrimmedDetail(): void
    {
        $history = RevisionHistoryFake::holding([1]);
        $revision = $this->revision($history);

        self::assertSame(2, $revision->raise(RevisionCause::CategoryAdded, "  own\n"));
        self::assertSame(3, $revision->raise(RevisionCause::CategoryDeactivated, 'own'));

        self::assertSame(['cause' => RevisionCause::CategoryAdded, 'detail' => 'own'], $history->rows[2]);
        self::assertSame(['cause' => RevisionCause::CategoryDeactivated, 'detail' => 'own'], $history->rows[3]);
        self::assertCount(3, $history->rows);
        self::assertSame(3, $revision->current());
    }

    public function testARaiseReturnsTheNumberTheStorageHandsOutGapsIncluded(): void
    {
        $history = RevisionHistoryFake::holding([1, 4], 9);

        self::assertSame(9, $this->revision($history)->raise(RevisionCause::Manual));
        self::assertSame(['cause' => RevisionCause::Manual, 'detail' => ''], $history->rows[9]);
    }

    public function testEveryCauseButTheInstallationsCanBeRaised(): void
    {
        $raisable = array_values(array_filter(
            RevisionCause::cases(),
            static fn (RevisionCause $cause): bool => $cause->canBeRaised()
        ));

        self::assertSame(
            [
                RevisionCause::Manual,
                RevisionCause::CategoryAdded,
                RevisionCause::CategoryRemoved,
                RevisionCause::CategoryActivated,
                RevisionCause::CategoryDeactivated,
                RevisionCause::CategoriesChanged,
            ],
            $raisable
        );
    }

    #[DataProvider('acceptedDetails')]
    public function testADetailThatFitsIsAccepted(string $detail, string $stored): void
    {
        $history = RevisionHistoryFake::holding([1]);

        $this->revision($history)->raise(RevisionCause::Manual, $detail);

        self::assertSame($stored, $history->rows[2]['detail']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function acceptedDetails(): array
    {
        return [
            'none' => ['', ''],
            '255 characters surrounded by spaces' => [
                '  ' . str_repeat('d', 255) . "\t\n",
                str_repeat('d', 255),
            ],
            '255 multibyte characters' => [str_repeat('ü', 255), str_repeat('ü', 255)],
        ];
    }

    #[DataProvider('refusedRaises')]
    public function testARefusedRaiseWritesNothing(
        InvalidRevisionReason $reason,
        RevisionCause $cause,
        string $detail,
        RevisionHistoryFake $history
    ): void {
        $before = $history->rows;

        self::assertSame($reason, $this->raiseReason($this->revision($history), $cause, $detail));
        self::assertSame($before, $history->rows);
    }

    /**
     * @return array<string, array{0: InvalidRevisionReason, 1: RevisionCause, 2: string, 3: RevisionHistoryFake}>
     */
    public static function refusedRaises(): array
    {
        $manual = RevisionCause::Manual;
        $cause = InvalidRevisionReason::Cause;
        $detail = InvalidRevisionReason::Detail;
        $exhausted = InvalidRevisionReason::Exhausted;

        return [
            'the installation\'s cause' => [$cause, RevisionCause::Installed, '', RevisionHistoryFake::holding([1])],
            'the installation\'s cause on an empty history' => [
                $cause,
                RevisionCause::Installed,
                '',
                new RevisionHistoryFake(),
            ],
            'a detail of 256 characters after trimming' => [
                $detail,
                $manual,
                ' ' . str_repeat('d', 256) . ' ',
                RevisionHistoryFake::holding([1]),
            ],
            'a detail with a tab inside' => [$detail, $manual, "own\tnote", RevisionHistoryFake::holding([1])],
            'a detail with a line feed inside' => [$detail, $manual, "own\nnote", RevisionHistoryFake::holding([1])],
            'a detail with a delete character' => [$detail, $manual, "own\x7Fnote", RevisionHistoryFake::holding([1])],
            'a detail with a C1 control character' => [
                $detail,
                $manual,
                "own\u{0085}note",
                RevisionHistoryFake::holding([1]),
            ],
            'a detail that is not UTF-8' => [$detail, $manual, "own\xFF", RevisionHistoryFake::holding([1])],
            'an invalid detail on an empty history' => [
                $detail,
                $manual,
                str_repeat('d', 256),
                new RevisionHistoryFake(),
            ],
            'the cause before the detail' => [
                $cause,
                RevisionCause::Installed,
                str_repeat('d', 256),
                RevisionHistoryFake::holding([1]),
            ],
            'the detail before the limit' => [
                $detail,
                $manual,
                "own\tnote",
                RevisionHistoryFake::holding([1, 999999999]),
            ],
            'a revision of 999 999 999' => [
                $exhausted,
                RevisionCause::CategoryAdded,
                'own',
                RevisionHistoryFake::holding([1, 999999999]),
            ],
            'a number beyond 999 999 999 handed out after a gap' => [
                $exhausted,
                $manual,
                '',
                RevisionHistoryFake::holding([1, 999999990], 1000000004),
            ],
        ];
    }

    public function testARaiseAnnouncesAChangeForEveryStore(): void
    {
        $change = new PolicyChangeFake();

        $this->revision(RevisionHistoryFake::holding([1]), $change)->raise(RevisionCause::Manual);

        self::assertSame([[]], $change->announced);
        self::assertSame(0, $change->flushes, 'A raise only announces; it cleans nothing itself.');
    }

    public function testARefusedRaiseAnnouncesNothing(): void
    {
        $change = new PolicyChangeFake();
        $revision = $this->revision(RevisionHistoryFake::holding([1, 999999990], 1000000004), $change);

        self::assertSame(InvalidRevisionReason::Exhausted, $this->raiseReason($revision, RevisionCause::Manual, ''));
        self::assertSame(InvalidRevisionReason::Cause, $this->raiseReason($revision, RevisionCause::Installed, ''));
        self::assertSame([], $change->announced);
    }

    public function testReadingTheRevisionAnnouncesNothing(): void
    {
        $change = new PolicyChangeFake();

        $this->revision(RevisionHistoryFake::holding([1, 3]), $change)->current();

        self::assertSame([], $change->announced);
    }

    public function testTheRevisionBelowTheLimitCanStillBeRaisedToIt(): void
    {
        $history = RevisionHistoryFake::holding([1, 999999998]);

        self::assertSame(999999999, $this->revision($history)->raise(RevisionCause::Manual));
        self::assertSame(
            InvalidRevisionReason::Exhausted,
            $this->raiseReason($this->revision($history), RevisionCause::Manual, '')
        );
    }

    private function revision(RevisionHistoryFake $history, ?PolicyChangeFake $change = null): PolicyRevision
    {
        return new PolicyRevision(
            $history,
            $change ?? new PolicyChangeFake(),
            new RevisionRaiseResultFactoryFake()
        );
    }

    private function raiseReason(PolicyRevision $revision, RevisionCause $cause, string $detail): ?InvalidRevisionReason
    {
        try {
            $revision->raise($cause, $detail);
        } catch (InvalidRevisionException $exception) {
            return $exception->getReason();
        }

        return null;
    }
}
