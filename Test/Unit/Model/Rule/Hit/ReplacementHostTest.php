<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RegistrableHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\ReplacementHost;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\ObservationFlagsFake;
use PHPUnit\Framework\TestCase;

/**
 * The likely replacement of a stale rule is the first flagged host that shares the registrable part of one of the
 * rule's address patterns
 */
class ReplacementHostTest extends TestCase
{
    public function testTheCandidatesAreTheFlaggedHostsOfTheLast30DaysWithoutTheShopsOwnPages(): void
    {
        $flags = new ObservationFlagsFake([$this->flagged(''), $this->flagged('cdn.example.net')]);

        self::assertSame(['cdn.example.net'], $this->replacements($flags)->candidates());
        self::assertSame([30], $flags->asked);
    }

    public function testTheFirstCandidateOfTheSameOwnerIsTheOne(): void
    {
        self::assertSame('b.example.net', $this->replacements()->among(
            RuleTarget::ScriptSrc,
            ['static.example.net/c/snippet.js'],
            ['a.example.org', 'b.example.net', 'c.example.net']
        ));
    }

    public function testAnyOfTheRulesPatternsMayShareTheOwner(): void
    {
        self::assertSame('player.example.co.uk', $this->replacements()->among(
            RuleTarget::EmbedSrc,
            ['video.example.net/embed/', 'www.example.co.uk/embed/'],
            ['player.example.co.uk']
        ));
    }

    public function testAWildcardPatternIsReadWithoutItsLead(): void
    {
        self::assertSame('example.net', $this->replacements()->among(
            RuleTarget::ScriptSrc,
            ['*.example.net'],
            ['example.net']
        ));
    }

    public function testAHostOfAnotherOwnerUnderTheSameCountryIsNone(): void
    {
        self::assertNull($this->replacements()->among(
            RuleTarget::ScriptSrc,
            ['static.example.co.uk/x.js'],
            ['cdn.other.co.uk']
        ));
    }

    public function testAnInlineTextRuleHasNoReplacement(): void
    {
        self::assertNull($this->replacements()->among(RuleTarget::ScriptInline, ['example.net'], ['example.net']));
    }

    private function flagged(string $host): FlaggedHost
    {
        return new FlaggedHost($host, ['_tracker'], ObservationState::Before, 5, 0.1, ShareBasis::Reports);
    }

    private function replacements(ObservationFlagsFake $flags = new ObservationFlagsFake()): ReplacementHost
    {
        return new ReplacementHost($flags, new RegistrableHost());
    }
}
