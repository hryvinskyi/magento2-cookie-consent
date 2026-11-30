<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Locale;

use Hryvinskyi\CookieConsent\Model\Locale\LanguageNamesInterface;
use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocalesInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The scopes' locales and the languages' names through the real container, the store's configuration and the
 * admin's locale resolver
 */
#[AppArea('adminhtml')]
class ScopeLocalesTest extends TestCase
{
    #[ConfigFixture('general/locale/code', 'de_DE', 'store', 'default')]
    public function testEveryScopeHasTheLocaleTheStoreReadsAndTheAdminStoreIsLeftOut(): void
    {
        $locales = $this->locales()->locales();

        self::assertSame('de_DE', $locales['store:1'] ?? null);
        self::assertSame(
            ['default', 'website:1', 'store:1'],
            array_keys($locales),
            'The installation of the tests has one website and one store view, and the admin ones are left out.'
        );
        self::assertSame($locales['default'], $locales['website:1']);
    }

    public function testALanguageIsNamedForTheAdminReader(): void
    {
        $name = $this->languageNames()->name('de_DE');

        self::assertNotSame('', $name);
        self::assertNotSame('de_DE', $name);
    }

    private function locales(): ScopeLocalesInterface
    {
        $locales = Bootstrap::getObjectManager()->get(ScopeLocalesInterface::class);
        self::assertInstanceOf(ScopeLocalesInterface::class, $locales);

        return $locales;
    }

    private function languageNames(): LanguageNamesInterface
    {
        $names = Bootstrap::getObjectManager()->get(LanguageNamesInterface::class);
        self::assertInstanceOf(LanguageNamesInterface::class, $names);

        return $names;
    }
}
