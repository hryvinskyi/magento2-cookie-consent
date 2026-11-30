<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Banner\BannerTemplatesInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The storefront's two templates rendered from the admin through the real container: both are there, their fixed
 * wording reads as the store view's storefront words it, and the admin's own wording is untouched afterwards
 */
#[AppArea('adminhtml')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class BannerTemplatesTest extends TestCase
{
    protected function tearDown(): void
    {
        SecondStoreTranslation::cleanCache();
    }

    public function testBothTemplatesAreRenderedForTheAdminStore(): void
    {
        $markup = $this->templates()->markup(0);

        self::assertStringContainsString('<template id="hryvinskyi-cookie-consent-banner">', $markup);
        self::assertStringContainsString('<template id="hryvinskyi-cookie-consent-trigger">', $markup);
        self::assertStringContainsString('Cookie settings', $markup);
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreViewsTemplatesReadInItsWordingAndTheAdminsStaysAsItWas(): void
    {
        $this->translate('Cookie settings', 'Cookie-Einstellungen');

        $markup = $this->templates()->markup(SecondStoreTranslation::storeId());

        self::assertStringContainsString('Cookie-Einstellungen', $markup);
        self::assertStringNotContainsString('>Cookie settings<', $markup);
        self::assertSame('Cookie settings', (string) __('Cookie settings'));
    }

    /**
     * @return BannerTemplatesInterface
     */
    private function templates(): BannerTemplatesInterface
    {
        $templates = Bootstrap::getObjectManager()->get(BannerTemplatesInterface::class);
        self::assertInstanceOf(BannerTemplatesInterface::class, $templates);

        return $templates;
    }

    /**
     * Stores a translation of a phrase for the second store view and cleans the translation cache
     *
     * @param string $phrase
     * @param string $translation
     * @return void
     */
    private function translate(string $phrase, string $translation): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $resource->getConnection()->insert($resource->getTableName('translation'), [
            'string' => $phrase,
            'store_id' => SecondStoreTranslation::storeId(),
            'translate' => $translation,
            'locale' => SecondStoreTranslation::LOCALE,
            'crc_string' => crc32($phrase),
        ]);
        SecondStoreTranslation::cleanCache();
    }
}
