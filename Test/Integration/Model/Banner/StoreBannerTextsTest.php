<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Banner;

use Hryvinskyi\CookieConsent\Api\BannerTextsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerTextsInterface as BannerTextsData;
use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\BannerPhrasesTranslation;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\TranslateInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Through the real container, each store view reads its banner's wording in its own language whoever asks, and a
 * saved text wins over the phrase, inherited from the website as the configuration inherits
 *
 * Website-scope values are written to the configuration table and the configuration is reloaded, since a fixture
 * value at website scope does not reach a store view's already merged settings; they are deleted and the
 * configuration is reloaded again when the test ends.
 */
#[DbIsolation(true)]
class StoreBannerTextsTest extends TestCase
{
    /**
     * @var list<array{0: string, 1: string, 2: int}>
     */
    private array $written = [];

    protected function tearDown(): void
    {
        $writer = Bootstrap::getObjectManager()->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);
        foreach ($this->written as [$path, $scope, $scopeId]) {
            $writer->delete($path, $scope, $scopeId);
        }
        if ($this->written !== []) {
            $this->reinitConfig();
        }
        SecondStoreTranslation::cleanCache();
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testFromTheAdminAreaAGermanStoreViewWithNoSavedTextsReadsTheGermanPhrases(): void
    {
        BannerPhrasesTranslation::write();

        $german = $this->reader()->forStore(SecondStoreTranslation::storeId());
        $english = $this->reader()->forStore($this->defaultStoreId());

        self::assertSame(array_values(BannerPhrasesTranslation::GERMAN), $this->texts($german));
        self::assertSame(array_values(StoreBannerTexts::PHRASES), $this->texts($english));
    }

    #[AppArea('frontend')]
    #[AppIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testOnTheGermanStoreViewsOwnStorefrontTheGermanPhrasesAreRead(): void
    {
        BannerPhrasesTranslation::write();
        $storeId = SecondStoreTranslation::storeId();
        $storeManager = $this->storeManager();
        $initialStoreId = (int) $storeManager->getStore()->getId();
        $locale = $this->localeResolver()->getLocale();
        $theme = $this->design()->getDesignTheme();

        // A request of the second store view: its store and locale are resolved as the storefront resolves them.
        $storeManager->setCurrentStore($storeId);
        $this->localeResolver()->setLocale(SecondStoreTranslation::LOCALE);
        $this->translate()->setLocale(SecondStoreTranslation::LOCALE);

        try {
            self::assertSame(
                array_values(BannerPhrasesTranslation::GERMAN),
                $this->texts($this->reader()->forStore($storeId))
            );
            self::assertSame(
                array_values(StoreBannerTexts::PHRASES),
                $this->texts($this->reader()->forStore($this->defaultStoreId())),
                'Another store view read from this request gets its own language.'
            );
            self::assertSame($storeId, (int) $storeManager->getStore()->getId());
        } finally {
            $storeManager->setCurrentStore($initialStoreId);
            $this->localeResolver()->setLocale($locale);
            $this->translate()->setLocale($locale)->loadData('frontend');
            $this->design()->setDesignTheme($theme, 'frontend');
        }
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', 'de_DE', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    #[Config(StoreBannerTexts::XML_PATH_TITLE, 'Kekse, bitte', ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testASavedStoreViewTitleWinsOverThePhraseAndTheOtherTextsStayTranslated(): void
    {
        BannerPhrasesTranslation::write();

        $texts = $this->reader()->forStore(SecondStoreTranslation::storeId());

        self::assertSame('Kekse, bitte', $texts->getTitle());
        self::assertSame(BannerPhrasesTranslation::GERMAN[StoreBannerTexts::XML_PATH_ACCEPT], $texts->getAcceptLabel());
        self::assertSame('We use cookies', $this->reader()->forStore($this->defaultStoreId())->getTitle());
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    public function testTheWebsitesTextIsInheritedByAStoreViewWithoutItsOwn(): void
    {
        $websiteId = (int) $this->storeManager()->getStore(SecondStoreTranslation::STORE_CODE)->getWebsiteId();
        $this->save(
            StoreBannerTexts::XML_PATH_ACCEPT,
            'OK for the website',
            ScopeInterface::SCOPE_WEBSITES,
            $websiteId
        );
        $this->save(
            StoreBannerTexts::XML_PATH_ACCEPT,
            'OK for the second view',
            ScopeInterface::SCOPE_STORES,
            SecondStoreTranslation::storeId()
        );
        $this->reinitConfig();

        self::assertSame(
            'OK for the second view',
            $this->reader()->forStore(SecondStoreTranslation::storeId())->getAcceptLabel()
        );
        self::assertSame('OK for the website', $this->reader()->forStore($this->defaultStoreId())->getAcceptLabel());
    }

    /**
     * The ten texts in the order of the built-in phrases
     *
     * @param BannerTextsData $texts
     * @return list<string>
     */
    private function texts(BannerTextsData $texts): array
    {
        return [
            $texts->getTitle(),
            $texts->getMessage(),
            $texts->getAcceptLabel(),
            $texts->getRejectLabel(),
            $texts->getChooseLabel(),
            $texts->getLinkText(),
            $texts->getRenewalTitle(),
            $texts->getRenewalMessage(),
            $texts->getSignalNotice(),
            $texts->getSavedMessage(),
        ];
    }

    private function save(string $path, string $value, string $scope, int $scopeId): void
    {
        $writer = Bootstrap::getObjectManager()->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);
        $writer->save($path, $value, $scope, $scopeId);
        $this->written[] = [$path, $scope, $scopeId];
    }

    private function reinitConfig(): void
    {
        $config = Bootstrap::getObjectManager()->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }

    private function reader(): BannerTextsInterface
    {
        $reader = Bootstrap::getObjectManager()->get(BannerTextsInterface::class);
        self::assertInstanceOf(BannerTextsInterface::class, $reader);

        return $reader;
    }

    private function defaultStoreId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getId();
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }

    private function localeResolver(): ResolverInterface
    {
        $resolver = Bootstrap::getObjectManager()->get(ResolverInterface::class);
        self::assertInstanceOf(ResolverInterface::class, $resolver);

        return $resolver;
    }

    private function translate(): TranslateInterface
    {
        $translate = Bootstrap::getObjectManager()->get(TranslateInterface::class);
        self::assertInstanceOf(TranslateInterface::class, $translate);

        return $translate;
    }

    private function design(): DesignInterface
    {
        $design = Bootstrap::getObjectManager()->get(DesignInterface::class);
        self::assertInstanceOf(DesignInterface::class, $design);

        return $design;
    }
}
