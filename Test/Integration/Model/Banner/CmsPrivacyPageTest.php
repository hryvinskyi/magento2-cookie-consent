<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Banner\CmsPrivacyPage;
use Hryvinskyi\CookieConsent\Model\Banner\PrivacyPageInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Read from the admin area, the privacy address is the storefront address of the page in the store view it is shown
 * in, and no address in a store view it is not shown in or while it is switched off
 *
 * Pages a test saves are rolled back with its transaction. The page is named at the second store view's own scope:
 * a fixture value at a broader scope does not reach a store view created for the test.
 */
#[AppArea('adminhtml')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class CmsPrivacyPageTest extends TestCase
{
    private const KEY = 'cookie-consent-fixture-privacy';
    private const SECOND_STORE = 'fixture_second_store';

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(CmsPrivacyPage::XML_PATH_PAGE, self::KEY, ScopeInterface::SCOPE_STORE, self::SECOND_STORE)]
    #[Config(CmsPrivacyPage::XML_PATH_PAGE, self::KEY, ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageShownInOneStoreViewOnlyHasAnAddressThereAndNowhereElse(): void
    {
        $secondId = SecondStoreTranslation::storeId();
        $this->savePage([$secondId], true);

        $address = $this->privacyPage()->url($secondId);

        $store = $this->storeManager()->getStore($secondId);
        self::assertInstanceOf(Store::class, $store);
        $base = $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, $store->isUrlSecure());
        self::assertSame($base . self::KEY, $address);
        self::assertMatchesRegularExpression('#^https?://[^/]+/#', $address);
        self::assertStringNotContainsString('/admin', $address, 'The admin area\'s URL builder was not used.');
        self::assertSame('', $this->privacyPage()->url($this->defaultStoreId()), 'The page is not shown there.');
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(CmsPrivacyPage::XML_PATH_PAGE, self::KEY . '|1', ScopeInterface::SCOPE_STORE, self::SECOND_STORE)]
    public function testAKeyStoredWithAnIdIsAddressedByItsKey(): void
    {
        $this->savePage([0], true);

        self::assertStringEndsWith(
            '/' . self::KEY,
            $this->privacyPage()->url(SecondStoreTranslation::storeId())
        );
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(CmsPrivacyPage::XML_PATH_PAGE, self::KEY, ScopeInterface::SCOPE_STORE, self::SECOND_STORE)]
    public function testAPageSwitchedOffHasNoAddress(): void
    {
        $this->savePage([0], false);

        self::assertSame('', $this->privacyPage()->url(SecondStoreTranslation::storeId()));
    }

    #[Config(CmsPrivacyPage::XML_PATH_PAGE, 'cookie-consent-no-such-page', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageThatDoesNotExistHasNoAddress(): void
    {
        self::assertSame('', $this->privacyPage()->url($this->defaultStoreId()));
    }

    /**
     * Save the fixture page, shown in the given store views (0 for all)
     *
     * @param list<int> $storeIds
     * @param bool $active
     * @return void
     */
    private function savePage(array $storeIds, bool $active): void
    {
        $page = Bootstrap::getObjectManager()->create(Page::class);
        self::assertInstanceOf(Page::class, $page);
        $page->setTitle('Privacy')
            ->setIdentifier(self::KEY)
            ->setIsActive($active)
            ->setPageLayout('1column')
            ->setContent('Privacy');
        $page->setData('store_id', $storeIds);

        $repository = Bootstrap::getObjectManager()->get(PageRepositoryInterface::class);
        self::assertInstanceOf(PageRepositoryInterface::class, $repository);
        $repository->save($page);
    }

    private function privacyPage(): PrivacyPageInterface
    {
        $privacyPage = Bootstrap::getObjectManager()->get(PrivacyPageInterface::class);
        self::assertInstanceOf(PrivacyPageInterface::class, $privacyPage);

        return $privacyPage;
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
}
