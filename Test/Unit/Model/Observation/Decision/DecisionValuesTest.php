<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcome;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DecisionStampFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * A stamp the row cannot hold and an outcome whose parts contradict each other are never made
 */
class DecisionValuesTest extends TestCase
{
    public function testAPersonIsStampedByNameAndNowAndNoPersonByAnEmptyName(): void
    {
        $stamps = DecisionStampFactoryFake::stamps(new ClockFake(1794571200));

        $person = $stamps->byPerson('jane.admin');
        $nobody = $stamps->unnamed();

        self::assertSame('jane.admin', $person->getActor());
        self::assertSame(1794571200, $person->getDecidedAt());
        self::assertSame('', $nobody->getActor());
        self::assertSame(1794571200, $nobody->getDecidedAt());
    }

    public function testAPersonsStampNeedsAName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DecisionStampFactoryFake::stamps()->byPerson('');
    }

    public function testAStampTakesANameOfFortyCharactersAndNoMore(): void
    {
        self::assertSame(40, mb_strlen((new DecisionStamp(str_repeat('é', 40), 0))->getActor()));

        $refused = 0;
        foreach ([str_repeat('a', 41), "jane\nadmin", "\xC3\x28", ''] as $index => $actor) {
            try {
                new DecisionStamp($actor, $index === 3 ? -1 : 0);
            } catch (\InvalidArgumentException) {
                ++$refused;
            }
        }
        self::assertSame(4, $refused, 'A stamp the row cannot hold is never made.');
    }

    public function testAnOutcomeNamesATrackerExactlyWhenOneGivesTheName(): void
    {
        $declared = new DeclareOutcome(
            DeclareResult::AlreadyDeclared,
            1,
            '_n',
            '',
            '_n',
            'statistics',
            HoldBackResult::None,
            '',
            '',
            '',
            false,
            9
        );
        self::assertTrue($declared->isDeclared());

        $refused = new DeclareOutcome(DeclareResult::Gone, 1, '', '', '', '', HoldBackResult::None, '', '', '', false);
        self::assertFalse($refused->isDeclared());
        self::assertNull($refused->getTrackerId());

        $this->assertContradiction(
            fn () => $this->outcome(DeclareResult::Declared, null)
        );
        $this->assertContradiction(
            fn () => $this->outcome(DeclareResult::Failed, 9)
        );
    }

    public function testAnOutcomeNamesARuleExactlyWhenOneHoldsTheHostBackForADeclaredName(): void
    {
        $this->assertContradiction(
            fn () => new DeclareOutcome(
                DeclareResult::Declared,
                1,
                '_n',
                '',
                '_n',
                'statistics',
                HoldBackResult::Created,
                'h.example',
                '',
                'statistics',
                true,
                9
            )
        );
        $this->assertContradiction(
            fn () => new DeclareOutcome(
                DeclareResult::NotWaiting,
                1,
                '_n',
                '',
                '',
                '',
                HoldBackResult::Existing,
                'h.example',
                '',
                'statistics',
                true,
                null,
                4
            )
        );
    }

    private function outcome(DeclareResult $result, ?int $trackerId): DeclareOutcome
    {
        return new DeclareOutcome($result, 1, '_n', '', '', '', HoldBackResult::None, '', '', '', false, $trackerId);
    }

    /**
     * @param callable(): mixed $make
     */
    private function assertContradiction(callable $make): void
    {
        $refused = false;
        try {
            $make();
        } catch (\InvalidArgumentException) {
            $refused = true;
        }
        self::assertTrue($refused, 'An outcome whose parts contradict each other is never made.');
    }
}
