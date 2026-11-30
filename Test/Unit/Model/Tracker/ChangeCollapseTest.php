<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeCollapse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every single change, pair and triple nets to the change a reader of the declaration sees
 *
 * A is added, E edited, R removed. Only the first and the last change count: added and finally removed is nothing,
 * finally removed is removed, first added is added, anything else is edited.
 */
class ChangeCollapseTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function sequences(): array
    {
        return [
            'A' => ['A', 'A'],
            'E' => ['E', 'E'],
            'R' => ['R', 'R'],
            'AA' => ['AA', 'A'],
            'AE' => ['AE', 'A'],
            'AR' => ['AR', null],
            'EA' => ['EA', 'E'],
            'EE' => ['EE', 'E'],
            'ER' => ['ER', 'R'],
            'RA' => ['RA', 'E'],
            'RE' => ['RE', 'E'],
            'RR' => ['RR', 'R'],
            'AAA' => ['AAA', 'A'],
            'AAE' => ['AAE', 'A'],
            'AAR' => ['AAR', null],
            'AEA' => ['AEA', 'A'],
            'AEE' => ['AEE', 'A'],
            'AER' => ['AER', null],
            'ARA' => ['ARA', 'A'],
            'ARE' => ['ARE', 'A'],
            'ARR' => ['ARR', null],
            'EAA' => ['EAA', 'E'],
            'EAE' => ['EAE', 'E'],
            'EAR' => ['EAR', 'R'],
            'EEA' => ['EEA', 'E'],
            'EEE' => ['EEE', 'E'],
            'EER' => ['EER', 'R'],
            'ERA' => ['ERA', 'E'],
            'ERE' => ['ERE', 'E'],
            'ERR' => ['ERR', 'R'],
            'RAA' => ['RAA', 'E'],
            'RAE' => ['RAE', 'E'],
            'RAR' => ['RAR', 'R'],
            'REA' => ['REA', 'E'],
            'REE' => ['REE', 'E'],
            'RER' => ['RER', 'R'],
            'RRA' => ['RRA', 'E'],
            'RRE' => ['RRE', 'E'],
            'RRR' => ['RRR', 'R'],
        ];
    }

    #[DataProvider('sequences')]
    public function testASequenceNetsToItsChange(string $sequence, ?string $expected): void
    {
        $letters = [
            'A' => TrackerChangeKind::Added,
            'E' => TrackerChangeKind::Edited,
            'R' => TrackerChangeKind::Removed,
        ];
        $changes = array_map(static fn (string $letter): TrackerChangeKind => $letters[$letter], str_split($sequence));

        self::assertSame($expected === null ? null : $letters[$expected], (new ChangeCollapse())->net($changes));
    }

    public function testNoChangeNetsToNothing(): void
    {
        self::assertNull((new ChangeCollapse())->net([]));
    }

    public function testTheSequencesAJournalCanHoldNetAsTheEditorShowsThem(): void
    {
        $collapse = new ChangeCollapse();

        self::assertSame(
            TrackerChangeKind::Added,
            $collapse->net([TrackerChangeKind::Added, TrackerChangeKind::Edited, TrackerChangeKind::Edited]),
            'A new tracker edited again is still new.'
        );
        self::assertNull(
            $collapse->net([TrackerChangeKind::Added, TrackerChangeKind::Edited, TrackerChangeKind::Removed]),
            'A tracker added and removed under one revision never reached a visitor.'
        );
        self::assertSame(
            TrackerChangeKind::Removed,
            $collapse->net([TrackerChangeKind::Edited, TrackerChangeKind::Removed]),
            'A tracker edited and then removed is removed.'
        );
    }
}
