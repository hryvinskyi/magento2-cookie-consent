<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerWrites;
use PHPUnit\Framework\TestCase;

/**
 * Every reason a tracker write can be refused for, and every reason a name is outside the grammar, has a text, so a
 * refusal the page shows is never unworded
 */
class TrackerRefusalPhrasesTest extends TestCase
{
    public function testWordsEveryReasonOfTheTrackerRulesAndAnUnknownTrackerOnce(): void
    {
        $reasons = array_map(
            static fn (TrackerRuleReason $reason): string => $reason->value,
            TrackerRuleReason::cases()
        );
        $reasons[] = TrackerWrites::UNKNOWN_TRACKER;
        sort($reasons);

        $phrases = (new TrackerRefusalPhrases())->phrases();
        $keys = array_keys($phrases);
        sort($keys);

        self::assertSame($reasons, $keys);
        foreach ($phrases as $reason => $phrase) {
            self::assertNotSame('', trim($phrase->render()), $reason);
        }
    }

    public function testWordsEveryReasonANameIsOutsideTheGrammar(): void
    {
        $reasons = array_map(
            static fn (InvalidPatternReason $reason): string => $reason->value,
            InvalidPatternReason::cases()
        );
        sort($reasons);

        $phrases = (new TrackerRefusalPhrases())->patternPhrases();
        $keys = array_keys($phrases);
        sort($keys);

        self::assertSame($reasons, $keys);
        foreach ($phrases as $reason => $phrase) {
            self::assertNotSame('', trim($phrase->render()), $reason);
        }
    }
}
