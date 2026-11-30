<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention;

use Hryvinskyi\AdminSetupWizard\Api\WizardUrlsInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;
use Hryvinskyi\CookieConsent\Api\TextCoverageInterface;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StoreTextsItem;
use Hryvinskyi\CookieConsent\Model\Text\LanguageNameInterface;
use Hryvinskyi\CookieConsent\Model\Text\StoreCoverage;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\AttentionItemFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * One warning per store view that shows another language's text, naming what is missing, and sending the person to
 * the setup wizard when banner texts are missing, else to the Declaration page for that store view
 */
class StoreTextsItemTest extends TestCase
{
    public function testNoStoreViewShowingAnotherLanguageNoItem(): void
    {
        self::assertSame([], $this->provider([])->items(null));
    }

    public function testAStoreViewMissingOnlyCategoryAndTrackerTextsLeadsToTheDeclarationForThatStoreView(): void
    {
        $items = $this->provider([new StoreCoverage(2, 'de_DE', ['categories' => 2, 'trackers' => 1])])->items(null);

        self::assertCount(1, $items);
        $item = $items[0];
        self::assertSame(AttentionSeverity::Warning, $item->getSeverity());
        self::assertSame('store_texts_2', $item->getCode());
        self::assertSame('Deutsch shows the English texts', $item->getTitle());
        self::assertSame('Not in German yet: 2 category texts, 1 tracker text.', $item->getDetail());
        self::assertSame('hryvinskyi_cookieconsent/declaration/index', $item->getActionRoute());
        self::assertSame(['store' => '2', 'filter' => 'text'], $item->getActionParams());
    }

    public function testAStoreViewMissingBannerTextsLeadsToTheSetupWizard(): void
    {
        $coverage = new StoreCoverage(2, 'de_DE', ['banner' => 4, 'categories' => 1, 'trackers' => 3]);

        $items = $this->provider([$coverage])->items(2);

        self::assertCount(1, $items);
        self::assertSame(
            'Not in German yet: 4 banner texts, 1 category text, 3 tracker texts.',
            $items[0]->getDetail()
        );
        self::assertSame(WizardUrlsInterface::ROUTE . 'index', $items[0]->getActionRoute());
        self::assertSame([WizardUrlsInterface::WIZARD_PARAM => 'cookie_consent'], $items[0]->getActionParams());
    }

    public function testEachStoreViewGetsItsOwnItemAndAskingAboutOneLeavesTheOthersOut(): void
    {
        $coverages = [
            new StoreCoverage(2, 'de_DE', ['trackers' => 1]),
            new StoreCoverage(3, 'fr_FR', ['categories' => 1]),
        ];

        $all = $this->provider($coverages)->items(null);
        $one = $this->provider($coverages)->items(3);

        self::assertSame(['store_texts_2', 'store_texts_3'], array_map(static fn ($item) => $item->getCode(), $all));
        self::assertCount(1, $one);
        self::assertSame('store_texts_3', $one[0]->getCode());
        self::assertSame('Not in French yet: 1 category text.', $one[0]->getDetail());
    }

    /**
     * @param list<StoreCoverageInterface> $coverages
     */
    private function provider(array $coverages): StoreTextsItem
    {
        $coverage = $this->createMock(TextCoverageInterface::class);
        $coverage->method('storesShowingOtherLanguage')->willReturn($coverages);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturnCallback(function (int $id): StoreInterface {
            $store = $this->createMock(StoreInterface::class);
            $store->method('getName')->willReturn($id === 2 ? 'Deutsch' : 'Français');

            return $store;
        });
        $names = new class implements LanguageNameInterface {
            public function of(string $locale): string
            {
                return ['en_US' => 'English', 'de_DE' => 'German', 'fr_FR' => 'French'][$locale] ?? $locale;
            }
        };

        return new StoreTextsItem(
            $coverage,
            $stores,
            new StoreLanguagesFake([2 => 'de_DE', 3 => 'fr_FR']),
            $names,
            new AttentionItemFactoryFake()
        );
    }
}
