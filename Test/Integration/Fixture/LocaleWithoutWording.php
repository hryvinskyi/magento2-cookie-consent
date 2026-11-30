<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Magento\Framework\App\Area;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\TranslateInterface;
use Magento\Framework\View\DesignInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Assert;

/**
 * A locale no installed translation file speaks, for a store view whose language has no shipped wording
 *
 * A test that means "a store view shows the source phrases because nothing translates them" sets the second fixture
 * store to this locale and proves the premise first: the storefront dictionary of the locale, loaded by a translator
 * of its own from every module's and theme's translation files and every language package, leaves each phrase the
 * test relies on as it is. A locale the modules gain wording for fails that proof loudly instead of turning the
 * test's English expectation silently wrong.
 *
 * A stored translation for the locale is written inside the test's database transaction; the translation cache is
 * cleaned after it is written, and the test cleans it again when it ends.
 */
class LocaleWithoutWording
{
    public const LOCALE = 'ja_JP';
    public const STATISTICS = 'Statistics';
    public const STATISTICS_TRANSLATION = '統計';

    /**
     * Prove that no translation file or language package of the locale translates any of the phrases
     *
     * The dictionary is loaded by a translator created for this check alone, over the storefront's configured theme
     * in a design of its own, and is not cached, so the process's own translator, design and translation cache are
     * left as they were whichever area the test runs in.
     *
     * @param list<string> $phrases
     * @return void
     */
    public static function assertNoWordingFor(array $phrases): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $design = $objectManager->create(DesignInterface::class);
        Assert::assertInstanceOf(DesignInterface::class, $design);
        $design->setArea(Area::AREA_FRONTEND);
        $design->setDefaultDesignTheme();
        $translate = $objectManager->create(TranslateInterface::class, ['viewDesign' => $design]);
        Assert::assertInstanceOf(TranslateInterface::class, $translate);
        $translate->setLocale(self::LOCALE);
        $translate->loadData(Area::AREA_FRONTEND, true);
        $dictionary = $translate->getData();

        foreach ($phrases as $phrase) {
            Assert::assertSame(
                $phrase,
                $dictionary[$phrase] ?? $phrase,
                'The ' . self::LOCALE . ' wording translates "' . $phrase . '"; this test needs a locale nothing '
                . 'translates it into.'
            );
        }
    }

    /**
     * Store a translation of the statistics category's name in the locale for the second fixture store
     *
     * @return void
     */
    public static function writeStatistics(): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        Assert::assertInstanceOf(ResourceConnection::class, $resource);
        $resource->getConnection()->insert(
            $resource->getTableName('translation'),
            [
                'string' => self::STATISTICS,
                'store_id' => SecondStoreTranslation::storeId(),
                'translate' => self::STATISTICS_TRANSLATION,
                'locale' => self::LOCALE,
                'crc_string' => crc32(self::STATISTICS),
            ]
        );
        SecondStoreTranslation::cleanCache();
    }
}
