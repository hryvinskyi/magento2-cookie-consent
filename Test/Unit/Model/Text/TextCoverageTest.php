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
use Hryvinskyi\CookieConsent\Model\Text\StoreCoverage;
use Hryvinskyi\CookieConsent\Model\Text\TextCoverage;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreCoverageFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\TextCoverageSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use PHPUnit\Framework\TestCase;

/**
 * One tracker's own text per store view, and the store views of another language counted by part
 */
class TextCoverageTest extends TestCase
{
    private const ENGLISH = 1;
    private const GERMAN = 2;
    private const FRENCH = 3;

    /**
     * @var PhraseTranslatorFake
     */
    private PhraseTranslatorFake $translator;

    protected function setUp(): void
    {
        $this->translator = new class extends PhraseTranslatorFake {
            public function inStore(int $storeId, array $phrases): array
            {
                parent::inStore($storeId, $phrases);
                $wording = [];
                foreach ($phrases as $phrase) {
                    $wording[$phrase] = $phrase === 'Translated phrase' ? 'Übersetzt' : $phrase;
                }

                return $wording;
            }
        };
    }

    public function testAPhraseTranslatedForTheStoreIsItsOwn(): void
    {
        $tracker = new TrackerFake('_a', purposePhrase: 'Translated phrase');

        self::assertTrue($this->coverage()->trackerHasOwnText($tracker, self::GERMAN));
    }

    public function testAPhraseNotTranslatedForTheStoreIsNot(): void
    {
        $tracker = new TrackerFake('_a', purposePhrase: 'Untranslated phrase');

        self::assertFalse($this->coverage()->trackerHasOwnText($tracker, self::GERMAN));
    }

    public function testAnEnglishStoreReadsAPhraseAsItsOwn(): void
    {
        $tracker = new TrackerFake('_a', purposePhrase: 'Untranslated phrase');

        self::assertTrue($this->coverage()->trackerHasOwnText($tracker, self::ENGLISH));
        self::assertSame([], $this->translator->calls);
    }

    public function testAStoredTextIsTheStoresOwn(): void
    {
        $tracker = (new TrackerFake('_a'))->setText(0, 'Counts visits', '')->setText(self::GERMAN, 'Zählt', '');

        self::assertTrue($this->coverage()->trackerHasOwnText($tracker, self::GERMAN));
        self::assertFalse($this->coverage()->trackerHasOwnText($tracker, self::FRENCH));
        self::assertTrue($this->coverage()->trackerHasOwnText($tracker, self::ENGLISH));
    }

    public function testAStoreTextWithOnlyARetentionIsNotAPurposeOfItsOwn(): void
    {
        $tracker = (new TrackerFake('_a'))->setText(0, 'Counts visits', '')->setText(self::GERMAN, '', '1 Jahr');

        self::assertFalse($this->coverage()->trackerHasOwnText($tracker, self::GERMAN));
    }

    public function testAnEmptyDefaultIsNobodysOwnText(): void
    {
        $tracker = (new TrackerFake('_a'))->setText(0, '', '1 year');

        self::assertFalse($this->coverage()->trackerHasOwnText($tracker, self::ENGLISH));
        self::assertFalse($this->coverage()->trackerHasOwnText($tracker, 0));
    }

    public function testTheDefaultTextsOwnAnyPurposeTheyHave(): void
    {
        $tracker = new TrackerFake('_a', purposePhrase: 'Untranslated phrase');

        self::assertTrue($this->coverage()->trackerHasOwnText($tracker, 0));
    }

    public function testOnlyStoreViewsOfAnotherLanguageWithATextFallingBackAreListedByPart(): void
    {
        $trackers = new TextCoverageSourceFake('trackers', [self::GERMAN => 3, self::FRENCH => 0, self::ENGLISH => 5]);
        $banner = new TextCoverageSourceFake('banner', [self::GERMAN => 0]);

        $stores = $this->coverage(['trackers' => $trackers, 'banner' => $banner])->storesShowingOtherLanguage();

        self::assertCount(1, $stores);
        self::assertSame(self::GERMAN, $stores[0]->getStoreId());
        self::assertSame('de_DE', $stores[0]->getLocale());
        self::assertSame(['trackers' => 3], $stores[0]->getMissingByPart());
        self::assertSame(3, $stores[0]->getMissing());
        self::assertSame(
            [self::GERMAN, self::FRENCH],
            $trackers->asked,
            'A store of the default language is not asked.'
        );
    }

    public function testAPoolItemThatIsNoCoverageSourceFails(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->coverage(['broken' => new \stdClass()]);
    }

    public function testTwoPartsWithOneCodeFail(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->coverage(['a' => new TextCoverageSourceFake('trackers'), 'b' => new TextCoverageSourceFake('trackers')]);
    }

    public function testAStoreCoverageNeverCountsBelowZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StoreCoverage(2, 'de_DE', ['trackers' => -1]);
    }

    /**
     * @param array<string, object> $sources
     */
    private function coverage(array $sources = []): TextCoverage
    {
        $languages = new StoreLanguagesFake(
            [self::ENGLISH => 'en_US', self::GERMAN => 'de_DE', self::FRENCH => 'fr_FR']
        );

        return new TextCoverage(
            new OwnTexts(new OwnTextRule(), $languages, $this->translator),
            $languages,
            new StoreCoverageFactoryFake(),
            $sources
        );
    }
}
