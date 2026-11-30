<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use Hryvinskyi\CookieConsent\Model\Text\OwnTexts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use PHPUnit\Framework\TestCase;

/**
 * Many fields are decided in one translation call per store view, and the default texts translate nothing
 */
class OwnTextsTest extends TestCase
{
    private const ENGLISH = 1;
    private const GERMAN = 2;

    /**
     * @var PhraseTranslatorFake
     */
    private PhraseTranslatorFake $translator;

    protected function setUp(): void
    {
        $this->translator = new PhraseTranslatorFake();
    }

    public function testAStoreViewOfAnotherLanguageTranslatesOnlyThePhrasesItFallsThroughToOnce(): void
    {
        $own = $this->ownTexts()->of(self::GERMAN, [
            ['store' => 'Zählt', 'default' => '', 'phrase' => 'Skipped'],
            ['store' => '', 'default' => 'Counts', 'phrase' => 'Hidden'],
            ['store' => '', 'default' => '', 'phrase' => 'Phrase'],
            ['store' => '', 'default' => '', 'phrase' => 'Phrase'],
            ['store' => '', 'default' => '', 'phrase' => ''],
        ]);

        self::assertSame([true, false, true, true, false], $own, 'The fake translates every phrase it is given.');
        self::assertSame([[self::GERMAN, ['Phrase']]], $this->translator->calls);
    }

    public function testAnEnglishStoreViewTranslatesNothing(): void
    {
        $own = $this->ownTexts()->of(self::ENGLISH, [
            ['store' => '', 'default' => '', 'phrase' => 'Phrase'],
            ['store' => '', 'default' => 'Counts', 'phrase' => ''],
        ]);

        self::assertSame([true, true], $own);
        self::assertSame([], $this->translator->calls);
    }

    public function testTheDefaultTextsAreTheirOwnWheneverTheyShowAnything(): void
    {
        $own = $this->ownTexts()->of(0, [
            ['store' => '', 'default' => '', 'phrase' => 'Phrase'],
            ['store' => '', 'default' => 'Counts', 'phrase' => ''],
            ['store' => '', 'default' => '', 'phrase' => ''],
        ]);

        self::assertSame([true, true, false], $own);
        self::assertSame([], $this->translator->calls);
    }

    public function testFallingBackCountsTheShownTextsThatAreNotTheStoreViewsOwn(): void
    {
        $this->translator = new class extends PhraseTranslatorFake {
            public function inStore(int $storeId, array $phrases): array
            {
                parent::inStore($storeId, $phrases);

                return array_combine($phrases, $phrases);
            }
        };

        $count = $this->ownTexts()->fallingBack(self::GERMAN, [
            ['store' => 'Zählt', 'default' => '', 'phrase' => ''],
            ['store' => '', 'default' => 'Counts', 'phrase' => ''],
            ['store' => '', 'default' => '', 'phrase' => 'Untranslated'],
            ['store' => '', 'default' => '', 'phrase' => ''],
        ]);

        self::assertSame(2, $count, 'A field shown nowhere is missing, not falling back.');
    }

    private function ownTexts(): OwnTexts
    {
        return new OwnTexts(
            new OwnTextRule(),
            new StoreLanguagesFake([self::ENGLISH => 'en_GB', self::GERMAN => 'de_DE']),
            $this->translator
        );
    }
}
