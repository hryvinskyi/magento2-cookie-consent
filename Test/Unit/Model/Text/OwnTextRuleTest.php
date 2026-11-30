<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The text a store view shows is its own when it is the store view's, a default text in its language, or a phrase
 * it translates or reads in the phrases' own language
 */
class OwnTextRuleTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string, 4: bool, 5: bool, 6: bool}>
     */
    public static function cases(): array
    {
        return [
            'a stored text of its own' => ['Zählt', 'Counts', 'Phrase', 'Phrase', false, false, true],
            'a stored text wins over a default of another language' => ['Zählt', 'Counts', '', '', false, false, true],
            'a default text in its language' => ['', 'Zählt', '', '', true, false, true],
            'a default text of another language' => ['', 'Counts', '', '', false, false, false],
            'a default text hides a translated phrase' => ['', 'Counts', 'Phrase', 'Phrase DE', false, false, false],
            'a translated phrase' => ['', '', 'Phrase', 'Phrase DE', false, false, true],
            'an untranslated phrase' => ['', '', 'Phrase', 'Phrase', false, false, false],
            'an untranslated phrase in an English store' => ['', '', 'Phrase', 'Phrase', false, true, true],
            'an empty default and no phrase' => ['', '', '', '', true, true, false],
        ];
    }

    #[DataProvider('cases')]
    public function testTheTextAStoreViewShowsIsItsOwnOrNot(
        string $store,
        string $default,
        string $phrase,
        string $wording,
        bool $speaksDefault,
        bool $speaksSource,
        bool $own
    ): void {
        self::assertSame(
            $own,
            (new OwnTextRule())->isOwn($store, $default, $phrase, $wording, $speaksDefault, $speaksSource)
        );
    }

    public function testATextIsShownWhenAnyStepHasOne(): void
    {
        $rule = new OwnTextRule();

        self::assertTrue($rule->isShown('Zählt', '', ''));
        self::assertTrue($rule->isShown('', 'Counts', ''));
        self::assertTrue($rule->isShown('', '', 'Phrase'));
        self::assertFalse($rule->isShown('', '', ''));
    }

    public function testOnlyAPhraseTheStoreViewFallsThroughToNeedsItsWording(): void
    {
        $rule = new OwnTextRule();

        self::assertTrue($rule->needsWording('', '', 'Phrase', false));
        self::assertFalse($rule->needsWording('', '', 'Phrase', true), 'An English store reads the phrase as is.');
        self::assertFalse($rule->needsWording('', 'Counts', 'Phrase', false));
        self::assertFalse($rule->needsWording('Zählt', '', 'Phrase', false));
        self::assertFalse($rule->needsWording('', '', '', false));
    }
}
