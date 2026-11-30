<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleData;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * A blocking rule keeps what it was given and refuses a category code outside the grammar
 */
class BlockingRuleDataTest extends TestCase
{
    public function testItKeepsWhatItWasGiven(): void
    {
        $pattern = (new RulePatternFactoryFake())->create(RuleTarget::EmbedSrc, 'www.video.example/embed/');
        $rule = new BlockingRuleData(new CategoryCodeGrammar(), $pattern, 'marketing', 'Video');

        self::assertSame($pattern, $rule->getPattern());
        self::assertSame('marketing', $rule->getCategoryCode());
        self::assertSame('Video', $rule->getLabel());
    }

    public function testTheLabelIsEmptyUnlessGiven(): void
    {
        $pattern = (new RulePatternFactoryFake())->create(RuleTarget::ScriptSrc, 'tracker.example');

        self::assertSame('', (new BlockingRuleData(new CategoryCodeGrammar(), $pattern, 'marketing'))->getLabel());
    }

    public function testACategoryCodeOutsideTheGrammarIsRefused(): void
    {
        $pattern = (new RulePatternFactoryFake())->create(RuleTarget::ScriptSrc, 'tracker.example');

        try {
            new BlockingRuleData(new CategoryCodeGrammar(), $pattern, '1marketing');
        } catch (InvalidPatternException $exception) {
            self::assertSame(InvalidPatternReason::CategoryCode, $exception->getReason());
            return;
        }

        self::fail('The rule was not refused.');
    }
}
