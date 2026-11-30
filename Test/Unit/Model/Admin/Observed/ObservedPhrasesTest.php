<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleRefusalPhrases;
use PHPUnit\Framework\TestCase;

/**
 * The Observed page's wording holds exactly the keys of the page's contract (`observed-phrases.json`), which the
 * island's tests prove it asks for, each with a text; a refusal of the tracker's or the rule's rules reads as it
 * reads on the page that owns those rules
 */
class ObservedPhrasesTest extends TestCase
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/observed-phrases.json';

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

    public function testEveryReasonOfTheTrackerRulesIsWorded(): void
    {
        $phrases = $this->phrases()->getPhrases();

        foreach (TrackerRuleReason::cases() as $reason) {
            self::assertArrayHasKey('observed.refused.tracker.' . $reason->value, $phrases);
        }
    }

    public function testEveryReasonOfTheBlockingRuleRulesIsWorded(): void
    {
        $phrases = $this->phrases()->getPhrases();

        foreach (BlockingRuleReason::cases() as $reason) {
            self::assertArrayHasKey('observed.refused.rule.' . $reason->value, $phrases);
        }
    }

    private function phrases(): ObservedPhrases
    {
        return new ObservedPhrases(new TrackerRefusalPhrases(), new RuleRefusalPhrases());
    }
}
