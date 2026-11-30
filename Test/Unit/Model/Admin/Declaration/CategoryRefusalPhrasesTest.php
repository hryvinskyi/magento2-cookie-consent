<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderReason;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryWrites;
use PHPUnit\Framework\TestCase;

/**
 * Every reason a category write can be refused for has a text, so a refusal the page shows is never unworded
 */
class CategoryRefusalPhrasesTest extends TestCase
{
    public function testWordsEveryReasonOfEveryRefusalOnce(): void
    {
        $reasons = array_merge(
            array_map(static fn (CategoryRuleReason $reason): string => $reason->value, CategoryRuleReason::cases()),
            array_map(static fn (CategoryOrderReason $reason): string => $reason->value, CategoryOrderReason::cases()),
            array_map(
                static fn (InvalidRevisionReason $reason): string => $reason->value,
                InvalidRevisionReason::cases()
            ),
            [CategoryWrites::UNKNOWN_CATEGORY]
        );
        sort($reasons);

        $phrases = (new CategoryRefusalPhrases())->phrases();
        $keys = array_keys($phrases);
        sort($keys);

        self::assertSame($reasons, $keys);
        foreach ($phrases as $reason => $phrase) {
            self::assertNotSame('', trim($phrase->render()), $reason);
        }
    }
}
