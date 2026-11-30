<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleWrites;
use PHPUnit\Framework\TestCase;

/**
 * Every reason a blocking rule write can be refused for has a text, and so does every reason the address grammar
 * refuses an address for: the maps are total
 */
class RuleRefusalPhrasesTest extends TestCase
{
    public function testWordsEveryReasonOfTheBlockingRuleRulesOnce(): void
    {
        $reasons = array_map(
            static fn (BlockingRuleReason $reason): string => $reason->value,
            BlockingRuleReason::cases()
        );
        $reasons[] = RuleWrites::UNKNOWN_RULE;
        $reasons[] = RuleRefusalPhrases::PATTERN_TAKEN_BY;
        sort($reasons);

        $phrases = (new RuleRefusalPhrases())->phrases();
        $keys = array_keys($phrases);
        sort($keys);

        self::assertSame($reasons, $keys);
        foreach ($phrases as $reason => $phrase) {
            self::assertNotSame('', trim($phrase->render()), $reason);
        }
    }

    public function testWordsEveryReasonTheAddressGrammarRefusesForOnce(): void
    {
        $reasons = array_map(
            static fn (InvalidPatternReason $reason): string => $reason->value,
            InvalidPatternReason::cases()
        );
        sort($reasons);

        $phrases = (new RuleRefusalPhrases())->patternPhrases();
        $keys = array_keys($phrases);
        sort($keys);

        self::assertSame($reasons, $keys);
        foreach ($phrases as $reason => $phrase) {
            self::assertNotSame('', trim($phrase->render()), $reason);
        }
    }
}
