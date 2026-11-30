<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The module's settings saved through the platform's own configuration page: the policy of the saved scope's stores
 * is rebuilt by the end of the request, and a lifetime out of range is refused with the range
 *
 * This runs both admin observers in their area: the settings save announces the scope's stores, the response
 * flushes. The parent class adds the page's access tests. Settings a test saved are deleted again and the
 * configuration is reloaded, so no later test reads them.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ConsentSettingsSaveTest extends AbstractBackendController
{
    private const SECTION = 'hryvinskyi_cookie_consent';

    /**
     * @var string
     */
    protected $resource = 'Magento_Config::config';

    /**
     * @var string
     */
    protected $uri = 'backend/admin/system_config/edit/section/' . self::SECTION;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->reader()->_resetState();
    }

    protected function tearDown(): void
    {
        $writer = $this->_objectManager->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);
        foreach ([ConsentSettings::XML_PATH_MODEL, ConsentSettings::XML_PATH_LIFETIME_DAYS] as $path) {
            $writer->delete($path);
            if ($this->secondStoreId() !== null) {
                $writer->delete($path, ScopeInterface::SCOPE_STORES, $this->secondStoreId());
            }
        }
        $config = $this->_objectManager->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
        $this->reader()->_resetState();
        $this->cacheType->restore();
        parent::tearDown();
    }

    public function testSavingTheDefaultScopeRebuildsThePolicyOfEveryStore(): void
    {
        $storeId = $this->defaultStoreId();
        self::assertSame(ConsentModel::OptIn, $this->reader()->forStore($storeId)->getModel());

        $this->save([], ['model' => 'opt_out']);

        $this->assertSessionMessages(
            $this->containsEqual((string) __('You saved the configuration.')),
            MessageInterface::TYPE_SUCCESS
        );
        self::assertNull($this->cache()->load(StorefrontPolicy::CACHE_ID_PREFIX . $storeId));
        self::assertSame(ConsentModel::OptOut, $this->reader()->forStore($storeId)->getModel());
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    public function testSavingAStoreViewRebuildsThatStoreOnly(): void
    {
        $defaultId = $this->defaultStoreId();
        $secondId = SecondStoreTranslation::storeId();
        $this->reader()->forStore($defaultId);
        $this->reader()->forStore($secondId);

        $this->save(['store' => (string) $secondId], ['model' => 'notice']);

        self::assertNull($this->cache()->load(StorefrontPolicy::CACHE_ID_PREFIX . $secondId));
        self::assertNotNull($this->cache()->load(StorefrontPolicy::CACHE_ID_PREFIX . $defaultId));
        self::assertSame(ConsentModel::Notice, $this->reader()->forStore($secondId)->getModel());
        self::assertSame(ConsentModel::OptIn, $this->reader()->forStore($defaultId)->getModel());
    }

    public function testALifetimeOutOfRangeIsRefusedWithTheRange(): void
    {
        $this->save([], ['lifetime_days' => '401']);

        $this->assertSessionMessages(
            $this->containsEqual('The consent lifetime must be a whole number of days from 1 to 400.'),
            MessageInterface::TYPE_ERROR
        );
        $settings = $this->_objectManager->get(ConsentSettingsInterface::class);
        self::assertInstanceOf(ConsentSettingsInterface::class, $settings);
        self::assertSame(365 * 86400, $settings->getLifetime($this->defaultStoreId()));
    }

    /**
     * Post the consent group of the section, in a scope
     *
     * @param array<string, string> $scope the request's website or store parameter; empty for the default scope
     * @param array<string, string> $fields each field to its value
     */
    private function save(array $scope, array $fields): void
    {
        $values = [];
        foreach ($fields as $field => $value) {
            $values[$field] = ['value' => $value];
        }

        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setParams(['section' => self::SECTION] + $scope);
        $request->setPostValue(['groups' => ['consent' => ['fields' => $values]]]);
        $this->dispatch('backend/admin/system_config/save');
    }

    private function reader(): StorefrontPolicy
    {
        $reader = $this->_objectManager->get(StorefrontPolicyInterface::class);
        self::assertInstanceOf(StorefrontPolicy::class, $reader);

        return $reader;
    }

    private function cache(): ConsentCacheInterface
    {
        $cache = $this->_objectManager->get(ConsentCacheInterface::class);
        self::assertInstanceOf(ConsentCacheInterface::class, $cache);

        return $cache;
    }

    private function defaultStoreId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getId();
    }

    /**
     * The second fixture store's id; null when the test did not create it
     */
    private function secondStoreId(): ?int
    {
        foreach ($this->storeManager()->getStores() as $store) {
            if ($store->getCode() === SecondStoreTranslation::STORE_CODE) {
                return (int) $store->getId();
            }
        }

        return null;
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = $this->_objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }
}
