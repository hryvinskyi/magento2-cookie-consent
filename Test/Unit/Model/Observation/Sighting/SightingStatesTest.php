<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Model\Observation\SightingStates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A sighting's state read from what a browser sent or the counters stored, and the flag: the worst state seen
 */
class SightingStatesTest extends TestCase
{
    /**
     * @return array<string, array{string, ObservationState}>
     */
    public static function values(): array
    {
        return [
            'before' => ['before', ObservationState::Before],
            'refused' => ['refused', ObservationState::Refused],
            'allowed' => ['allowed', ObservationState::Allowed],
            'empty' => ['', ObservationState::Unknown],
            'junk' => ['granted', ObservationState::Unknown],
            'another case' => ['Before', ObservationState::Unknown],
            'padded' => [' before', ObservationState::Unknown],
            'markup' => ['<b>before</b>', ObservationState::Unknown],
        ];
    }

    #[DataProvider('values')]
    public function testAValueIsReadAsItsStateAndAnythingElseAsUnknown(string $value, ObservationState $state): void
    {
        self::assertSame($state, (new SightingStates())->parse($value));
    }

    /**
     * @return array<string, array{list<string>, ObservationState}>
     */
    public static function seen(): array
    {
        return [
            'nothing seen' => [[], ObservationState::Unknown],
            'only unknown' => [['', ''], ObservationState::Unknown],
            'only junk' => [['granted', 'BEFORE'], ObservationState::Unknown],
            'allowed and unknown' => [['', 'allowed'], ObservationState::Allowed],
            'refused beats allowed' => [['allowed', 'refused'], ObservationState::Refused],
            'before beats everything' => [['refused', 'allowed', 'before', ''], ObservationState::Before],
        ];
    }

    /**
     * @param list<string> $values
     * @param ObservationState $worst
     */
    #[DataProvider('seen')]
    public function testTheFlagIsTheWorstStateSeenAndNoneWhenNothingKnownWasSeen(
        array $values,
        ObservationState $worst
    ): void {
        self::assertSame($worst, (new SightingStates())->worst($values));
    }
}
