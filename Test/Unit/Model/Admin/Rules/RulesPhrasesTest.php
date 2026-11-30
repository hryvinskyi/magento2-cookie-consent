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
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleWrites;
use PHPUnit\Framework\TestCase;

/**
 * The Blocking rules page's wording holds exactly the keys of the page's contract (`rules-phrases.json`), which the
 * island's tests prove it asks for, each with a text; every reason a write can be refused for is worded, so a refusal
 * the page shows is never blank
 */
class RulesPhrasesTest extends TestCase
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/rules-phrases.json';

    public function testHoldsExactlyTheContractsKeysEachWithAText(): void
    {
        $contract = json_decode((string) file_get_contents(self::CONTRACT), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($contract);

        $phrases = $this->phrases()->getPhrases();

        self::assertSame($contract['keys'] ?? null, array_keys($phrases));
        foreach ($phrases as $key => $text) {
            self::assertNotSame('', trim($text), $key);
        }
    }

    public function testCountedTextsCarryTheCountAsTheirFirstPlaceholder(): void
    {
        foreach ($this->phrases()->getPhrases() as $key => $text) {
            if (str_ends_with($key, '.one') || str_ends_with($key, '.other')) {
                self::assertStringContainsString('%1', $text, $key);
            }
        }
    }

    public function testEveryReasonOfEveryRefusalIsWordedUnderItsPrefix(): void
    {
        $phrases = $this->phrases()->getPhrases();

        foreach (BlockingRuleReason::cases() as $reason) {
            self::assertArrayHasKey(RuleRefusalPhrases::KEY_PREFIX . $reason->value, $phrases);
        }
        self::assertArrayHasKey(RuleRefusalPhrases::KEY_PREFIX . RuleWrites::UNKNOWN_RULE, $phrases);
        self::assertArrayHasKey(RuleRefusalPhrases::KEY_PREFIX . RuleRefusalPhrases::PATTERN_TAKEN_BY, $phrases);
        foreach (InvalidPatternReason::cases() as $reason) {
            self::assertArrayHasKey(RuleRefusalPhrases::PATTERN_KEY_PREFIX . $reason->value, $phrases);
        }
    }

    public function testAnAddressAnotherRuleHasNamesTheAddressAndThatRule(): void
    {
        $text = $this->phrases()->getPhrases()[RuleRefusalPhrases::KEY_PREFIX . RuleRefusalPhrases::PATTERN_TAKEN_BY];

        self::assertStringContainsString('%1', $text);
        self::assertStringContainsString('%2', $text);
    }

    private function phrases(): RulesPhrases
    {
        return new RulesPhrases(new RuleRefusalPhrases());
    }
}
