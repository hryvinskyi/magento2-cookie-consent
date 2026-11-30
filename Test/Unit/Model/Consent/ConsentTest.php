<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;
use Hryvinskyi\CookieConsent\Model\Consent\Consent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A judged consent carries the decision's details exactly when it is decided
 */
class ConsentTest extends TestCase
{
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';

    public function testAnUndecidedConsentAllowsOnlyWhatItWasGiven(): void
    {
        $consent = new Consent(['necessary']);

        self::assertFalse($consent->isDecided());
        self::assertSame(['necessary'], $consent->getAllowedCodes());
        self::assertTrue($consent->allows('necessary'));
        self::assertFalse($consent->allows('marketing'));
        self::assertNull($consent->getId());
        self::assertNull($consent->getMethod());
        self::assertNull($consent->getDecidedAt());
    }

    public function testADecidedConsentCarriesItsDecision(): void
    {
        $consent = new Consent(['necessary', 'statistics'], self::ID, 1794528000, DecisionMethod::Custom);

        self::assertTrue($consent->isDecided());
        self::assertTrue($consent->allows('statistics'));
        self::assertFalse($consent->allows('Statistics'));
        self::assertSame(self::ID, $consent->getId());
        self::assertSame(DecisionMethod::Custom, $consent->getMethod());
        self::assertSame(1794528000, $consent->getDecidedAt());
    }

    #[DataProvider('refusals')]
    public function testAMixedConsentIsRefused(
        ?string $id,
        ?int $decidedAt,
        ?DecisionMethod $method,
        InvalidDecisionReason $reason
    ): void {
        try {
            new Consent(['necessary'], $id, $decidedAt, $method);
        } catch (InvalidDecisionException $exception) {
            self::assertSame($reason, $exception->getReason());
            return;
        }

        self::fail('The consent was not refused; expected ' . $reason->value . '.');
    }

    /**
     * @return array<string, array{0: ?string, 1: ?int, 2: ?DecisionMethod, 3: InvalidDecisionReason}>
     */
    public static function refusals(): array
    {
        return [
            'undecided with an id' => [self::ID, null, null, InvalidDecisionReason::InvalidId],
            'undecided with a time' => [null, 1794528000, null, InvalidDecisionReason::InvalidTime],
            'decided without an id' => [null, 1794528000, DecisionMethod::AcceptAll, InvalidDecisionReason::InvalidId],
            'decided without a time' => [self::ID, null, DecisionMethod::AcceptAll, InvalidDecisionReason::InvalidTime],
        ];
    }
}
