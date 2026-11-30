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
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A consent state holds only what the cookie codec can spell
 */
class ConsentStateTest extends TestCase
{
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';

    public function testAnUndecidedStateHoldsNothing(): void
    {
        $state = new ConsentState(new CategoryCodeGrammar(), new ConsentIdGrammar());

        self::assertFalse($state->isDecided());
        self::assertNull($state->getId());
        self::assertNull($state->getRevision());
        self::assertNull($state->getDecidedAt());
        self::assertNull($state->getMethod());
        self::assertSame([], $state->getGrantedCodes());
    }

    public function testADecidedStateKeepsWhatItWasGivenInOrder(): void
    {
        $state = new ConsentState(
            new CategoryCodeGrammar(),
            new ConsentIdGrammar(),
            self::ID,
            7,
            1794528000,
            ['statistics', 'necessary'],
            DecisionMethod::Custom
        );

        self::assertTrue($state->isDecided());
        self::assertSame(self::ID, $state->getId());
        self::assertSame(7, $state->getRevision());
        self::assertSame(1794528000, $state->getDecidedAt());
        self::assertSame(DecisionMethod::Custom, $state->getMethod());
        self::assertSame(['statistics', 'necessary'], $state->getGrantedCodes());
    }

    public function testTheBoundsThemselvesAreAccepted(): void
    {
        $codes = [];
        for ($i = 0; $i < 32; $i++) {
            $codes[] = sprintf('k%02d', $i) . str_repeat('a', 29);
        }

        $lowest = new ConsentState(
            new CategoryCodeGrammar(),
            new ConsentIdGrammar(),
            self::ID,
            1,
            1000000000,
            ['a'],
            DecisionMethod::AcceptAll
        );
        $highest = new ConsentState(
            new CategoryCodeGrammar(),
            new ConsentIdGrammar(),
            self::ID,
            999999999,
            9999999999,
            $codes,
            DecisionMethod::AcceptAll
        );

        self::assertTrue($lowest->isDecided());
        self::assertCount(32, $highest->getGrantedCodes());
    }

    /**
     * @param string|null $id
     * @param int|null $revision
     * @param int|null $decidedAt
     * @param list<string> $codes
     * @param DecisionMethod|null $method
     * @param InvalidDecisionReason $reason
     */
    #[DataProvider('refusals')]
    public function testAStateThatCannotBeSpelledIsRefused(
        ?string $id,
        ?int $revision,
        ?int $decidedAt,
        array $codes,
        ?DecisionMethod $method,
        InvalidDecisionReason $reason
    ): void {
        try {
            new ConsentState(
                new CategoryCodeGrammar(),
                new ConsentIdGrammar(),
                $id,
                $revision,
                $decidedAt,
                $codes,
                $method
            );
        } catch (InvalidDecisionException $exception) {
            self::assertSame($reason, $exception->getReason());
            return;
        }

        self::fail('The state was not refused; expected ' . $reason->value . '.');
    }

    /**
     * @return array<string, array{
     *     0: ?string, 1: ?int, 2: ?int, 3: list<string>, 4: ?DecisionMethod, 5: InvalidDecisionReason
     * }>
     */
    public static function refusals(): array
    {
        $custom = DecisionMethod::Custom;
        $codes = ['necessary'];
        $at = 1794528000;
        $badId = InvalidDecisionReason::InvalidId;
        $badRevision = InvalidDecisionReason::InvalidRevision;
        $badTime = InvalidDecisionReason::InvalidTime;
        $badCode = InvalidDecisionReason::InvalidCode;
        $tooMany = [];
        for ($i = 0; $i < 33; $i++) {
            $tooMany[] = sprintf('k%02d', $i);
        }

        return [
            'an id in upper case' => [strtoupper(self::ID), 7, $at, $codes, $custom, $badId],
            'an id of another version' => ['3f2b8a5e-9c1d-1e7a-b1f0-2d6c8e4a7b90', 7, $at, $codes, $custom, $badId],
            'an id of another variant' => ['3f2b8a5e-9c1d-4e7a-c1f0-2d6c8e4a7b90', 7, $at, $codes, $custom, $badId],
            'an id with a line break' => [self::ID . "\n", 7, $at, $codes, $custom, $badId],
            'no id' => [null, 7, $at, $codes, $custom, $badId],
            'revision zero' => [self::ID, 0, $at, $codes, $custom, $badRevision],
            'a ten-digit revision' => [self::ID, 1000000000, $at, $codes, $custom, $badRevision],
            'no revision' => [self::ID, null, $at, $codes, $custom, $badRevision],
            'a nine-digit time' => [self::ID, 7, 999999999, $codes, $custom, $badTime],
            'an eleven-digit time' => [self::ID, 7, 10000000000, $codes, $custom, $badTime],
            'no time' => [self::ID, 7, null, $codes, $custom, $badTime],
            'no code' => [self::ID, 7, $at, [], $custom, $badCode],
            '33 codes' => [self::ID, 7, $at, $tooMany, $custom, $badCode],
            'a repeated code' => [self::ID, 7, $at, ['necessary', 'necessary'], $custom, $badCode],
            'a code outside the grammar' => [self::ID, 7, $at, ['necessary', 'Stats'], $custom, $badCode],
            'an id before a time' => ['nope', 7, 1, $codes, $custom, $badId],
            'undecided with an id' => [self::ID, null, null, [], null, $badId],
            'undecided with a revision' => [null, 7, null, [], null, $badRevision],
            'undecided with a time' => [null, null, $at, [], null, $badTime],
            'undecided with codes' => [null, null, null, $codes, null, $badCode],
        ];
    }
}
