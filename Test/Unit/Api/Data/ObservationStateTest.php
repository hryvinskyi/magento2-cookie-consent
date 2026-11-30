<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Api\Data;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use PHPUnit\Framework\TestCase;

/**
 * The consent states of a sighting, ranked from worst to best; the two worst flag a name
 */
class ObservationStateTest extends TestCase
{
    public function testTheStatesRankFromBeforeAChoiceToUnknown(): void
    {
        $ranked = ObservationState::cases();
        usort(
            $ranked,
            static fn (ObservationState $a, ObservationState $b): int => $a->severity() <=> $b->severity()
        );

        self::assertSame(
            [ObservationState::Before, ObservationState::Refused, ObservationState::Allowed, ObservationState::Unknown],
            $ranked
        );
    }

    public function testOnlyBeforeAChoiceAndAfterARefusalFlagAName(): void
    {
        $flags = array_values(array_filter(
            ObservationState::cases(),
            static fn (ObservationState $state): bool => $state->isFlag()
        ));

        self::assertSame([ObservationState::Before, ObservationState::Refused], $flags);
    }

    public function testTheWorseOfTwoEqualStatesIsTheFirst(): void
    {
        self::assertSame(ObservationState::Refused, ObservationState::Refused->worse(ObservationState::Refused));
        self::assertSame(ObservationState::Before, ObservationState::Allowed->worse(ObservationState::Before));
        self::assertSame(ObservationState::Before, ObservationState::Before->worse(ObservationState::Unknown));
    }
}
