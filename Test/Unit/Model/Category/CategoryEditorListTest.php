<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Hryvinskyi\CookieConsent\Model\Category\CategoryEditorList;
use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\CategoryEditorRowFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Fake\RuleCountsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TrackerCountsFake;
use PHPUnit\Framework\TestCase;

/**
 * The editor lists every category with its typed texts, what each field falls back to, whether the scope shows it
 * in its own language and how many trackers and rules name it, translating the phrases once per store view
 */
class CategoryEditorListTest extends TestCase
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

    public function testTheDefaultTextsFallBackToThePhrasesWithoutTranslating(): void
    {
        $rows = $this->list()->forStore(0);

        self::assertSame(['necessary', 'marketing', 'partners'], $this->codesOf($rows));
        self::assertSame('Marketing', $rows[1]->getFallbackName());
        self::assertSame('Marketing description', $rows[1]->getFallbackDescription());
        self::assertTrue($rows[1]->hasOwnText());
        self::assertNull($rows[1]->getDefaultText());
        self::assertNull($rows[1]->getStoreText());
        self::assertSame('Partners', $rows[2]->getDefaultText()?->getName());
        self::assertSame([], $this->translator->calls);
    }

    public function testCountsComeFromTheTrackersAndTheRules(): void
    {
        $rows = $this->list()->forStore(0);

        self::assertSame([5, 4, 0], array_map(static fn ($row): int => $row->getTrackerCount(), $rows));
        self::assertSame([0, 2, 3], array_map(static fn ($row): int => $row->getRuleCount(), $rows));
        self::assertSame([true, false, false], array_map(static fn ($row): bool => $row->isEssential(), $rows));
        self::assertSame([true, true, false], array_map(static fn ($row): bool => $row->isOffered(), $rows));
    }

    public function testAStoreViewFallsBackToTheDefaultTextElseToTheTranslatedPhrase(): void
    {
        $rows = $this->list()->forStore(self::GERMAN);

        self::assertSame('2:Marketing', $rows[1]->getFallbackName());
        self::assertSame('Partners', $rows[2]->getFallbackName());
        self::assertSame('Partner', $rows[2]->getStoreText()?->getName());
        self::assertCount(1, $this->translator->calls);
        self::assertSame(self::GERMAN, $this->translator->calls[0][0]);
    }

    public function testOwnLanguageFollowsTheStoreViewsTextsAndLanguage(): void
    {
        $german = $this->list()->forStore(self::GERMAN);
        $english = $this->list()->forStore(self::ENGLISH);

        self::assertSame([true, true, false], array_map(static fn ($row): bool => $row->hasOwnText(), $german));
        self::assertSame([true, true, true], array_map(static fn ($row): bool => $row->hasOwnText(), $english));
    }

    /**
     * @param list<CategoryEditorRowInterface> $rows
     * @return list<string>
     */
    private function codesOf(array $rows): array
    {
        return array_map(static fn (CategoryEditorRowInterface $row): string => $row->getCode(), $rows);
    }

    private function list(): CategoryEditorList
    {
        $partners = new CategoryFake('partners', false, false, 20);
        $partners->setText(0, 'Partners', 'Our partners.');
        $partners->setText(self::GERMAN, 'Partner', '');

        return new CategoryEditorList(
            new CategoryRepositoryFake([
                CategoryFake::shipped('necessary', true),
                CategoryFake::shipped('marketing', false, 10),
                $partners,
            ]),
            new TrackerCountsFake(['necessary' => 5, 'marketing' => 4]),
            new RuleCountsFake(['marketing' => 2, 'partners' => 3]),
            new OwnTextRule(),
            new StoreLanguagesFake([self::ENGLISH => 'en_US', self::GERMAN => 'de_DE']),
            $this->translator,
            new CategoryEditorRowFactoryFake()
        );
    }
}
