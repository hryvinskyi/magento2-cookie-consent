<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\CategoryCoverageSource;
use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use Hryvinskyi\CookieConsent\Model\Text\OwnTexts;
use Hryvinskyi\CookieConsent\Model\Text\TrackerCoverageSource;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use PHPUnit\Framework\TestCase;

/**
 * The trackers and categories parts count the texts a store view shows in another language
 */
class CoverageSourcesTest extends TestCase
{
    private const GERMAN = 2;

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
                    $wording[$phrase] = str_starts_with($phrase, 'Translated') ? 'Übersetzt' : $phrase;
                }

                return $wording;
            }
        };
    }

    public function testTheTrackersPartCountsThePurposesFallingBack(): void
    {
        $rows = new DeclarationRowsFake();
        $rows->text($rows->add('_own', 'statistics'), self::GERMAN, 'Zählt', '');
        $rows->text($rows->add('_default', 'statistics'), 0, 'Counts', '');
        $rows->add('_translated', 'statistics', '', 'Translated phrase');
        $rows->add('_untranslated', 'statistics', '', 'Untranslated phrase');
        $rows->add('_nothing', 'statistics');
        $rows->text($rows->add('_retention_only', 'statistics'), 0, '', '1 year');

        $source = new TrackerCoverageSource($rows, $this->ownTexts());

        self::assertSame('trackers', $source->code());
        self::assertSame(2, $source->missing(self::GERMAN));
        self::assertSame([self::GERMAN], $rows->reads);
        self::assertCount(1, $this->translator->calls, 'One translation call whatever the number of trackers.');
    }

    public function testTheCategoriesPartCountsNamesAndDescriptionsOfActiveCategoriesFallingBack(): void
    {
        $typed = (new CategoryFake('statistics'))->setText(0, 'Statistics', 'Counts visits');
        $typed->setText(self::GERMAN, 'Statistik', '');
        $phrased = new CategoryFake('marketing', false, true, 2, 'Translated name', 'Untranslated description');
        $inactive = (new CategoryFake('preferences', false, false))->setText(0, 'Preferences', 'Remembers');

        $source = new CategoryCoverageSource(
            new CategoryRepositoryFake([$typed, $phrased, $inactive]),
            $this->ownTexts()
        );

        self::assertSame('categories', $source->code());
        self::assertSame(2, $source->missing(self::GERMAN), 'A description and an untranslated phrase.');
    }

    private function ownTexts(): OwnTexts
    {
        return new OwnTexts(
            new OwnTextRule(),
            new StoreLanguagesFake([1 => 'en_US', self::GERMAN => 'de_DE']),
            $this->translator
        );
    }
}
