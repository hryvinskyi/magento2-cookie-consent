<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\RuleMatch;
use PHPUnit\Framework\TestCase;

/**
 * A rule match keeps what it was given and refuses a category code outside the grammar
 */
class RuleMatchTest extends TestCase
{
    public function testItKeepsWhatItWasGiven(): void
    {
        $match = new RuleMatch(new CategoryCodeGrammar(), 'statistics', 'Counter');

        self::assertSame('statistics', $match->getCategoryCode());
        self::assertSame('Counter', $match->getLabel());
    }

    public function testACategoryCodeOutsideTheGrammarIsRefused(): void
    {
        try {
            new RuleMatch(new CategoryCodeGrammar(), '', '');
        } catch (InvalidPatternException $exception) {
            self::assertSame(InvalidPatternReason::CategoryCode, $exception->getReason());
            return;
        }

        self::fail('The match was not refused.');
    }
}
