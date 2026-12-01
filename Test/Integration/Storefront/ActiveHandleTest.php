<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Policy\StorefrontPolicy;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\StoreRuntimeElement;
use Hryvinskyi\CookieConsent\Observer\AddActiveHandle;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\Event;
use Magento\Framework\Event\ConfigInterface as EventConfigInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\ObjectManager\ObjectManager;
use Magento\Framework\View\Layout;
use Magento\Framework\View\Layout\Reader\Context as ReaderContext;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Model\Layout\Merge;
use Magento\Framework\View\Page\Layout\Reader as PageLayoutReader;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The storefront's `layout_load_before` names the observer: with the module off it adds nothing and builds
 * nothing behind it; with it on, the handle is added and its layout replaces the native notice with the runtime
 * block
 *
 * The observer the event configuration names is called with a fresh layout, as the layout builder calls it, and
 * no page is rendered: the test needs no head element and runs no other module's observer of the same event.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class ActiveHandleTest extends TestCase
{
    /**
     * @var TestObjectManager
     */
    private TestObjectManager $objectManager;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(TestObjectManager::class, $objectManager);
        $this->objectManager = $objectManager;
        $this->consentCache = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        foreach ([StorefrontPolicy::class, StoreRuntimeElement::class, AddActiveHandle::class] as $class) {
            $this->objectManager->removeSharedInstance($class);
        }
    }

    protected function tearDown(): void
    {
        foreach ([StorefrontPolicy::class, StoreRuntimeElement::class] as $class) {
            $this->objectManager->removeSharedInstance($class);
        }
        $this->consentCache->restore();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOffNoHandleIsAddedAndNothingBehindTheObserverIsBuilt(): void
    {
        $layout = $this->loadLayout();

        self::assertNotContains(AddActiveHandle::HANDLE, $layout->getUpdate()->getHandles());
        $built = $this->sharedInstances();
        self::assertArrayHasKey(AddActiveHandle::class, $built, 'The observer ran.');
        self::assertArrayNotHasKey(StorefrontPolicy::class, $built, 'The policy reader was not built.');
        self::assertArrayNotHasKey(StoreRuntimeElement::class, $built, 'The runtime element was not built.');
        $this->generate($layout);
        self::assertNotFalse($layout->getBlock('cookie_notices'), 'The native notice stays.');
        self::assertFalse($layout->getBlock('hryvinskyi.cookie.consent.head.runtime'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleOnTheHandleReplacesTheNativeNoticeWithTheRuntimeBlock(): void
    {
        $layout = $this->loadLayout();

        self::assertContains(AddActiveHandle::HANDLE, $layout->getUpdate()->getHandles());
        $this->generate($layout);
        self::assertFalse($layout->getBlock('cookie_notices'), 'The native notice is removed.');
        self::assertNotFalse($layout->getBlock('cookie_config'), 'The platform\'s cookie settings stay.');
        self::assertNotFalse($layout->getBlock('hryvinskyi.cookie.consent.head.runtime'));
        self::assertSame('head.additional', $layout->getParentName('hryvinskyi.cookie.consent.head.runtime'));
    }

    /**
     * A fresh storefront layout with the home page's handles, its updates loaded as the layout builder loads them
     *
     * @return Layout
     */
    private function loadLayout(): Layout
    {
        $layout = $this->objectManager->create(LayoutInterface::class);
        self::assertInstanceOf(Layout::class, $layout);
        $layout->getUpdate()->addHandle(['default', 'cms_index_index']);
        $this->observer()->execute(new Observer([
            'event' => new Event(['full_action_name' => 'cms_index_index', 'layout' => $layout]),
        ]));
        $layout->getUpdate()->load();

        return $layout;
    }

    /**
     * Build the layout's blocks inside its page layout, as the page builder does
     *
     * @param Layout $layout
     * @return void
     */
    private function generate(Layout $layout): void
    {
        $pageLayout = $this->objectManager->get(PageLayoutReader::class);
        self::assertInstanceOf(PageLayoutReader::class, $pageLayout);
        $update = $layout->getUpdate();
        self::assertInstanceOf(Merge::class, $update);
        $context = $layout->getReaderContext();
        self::assertInstanceOf(ReaderContext::class, $context);
        $declared = $update->getPageLayout();
        $pageLayout->read($context, is_string($declared) && $declared !== '' ? $declared : '1column');
        $layout->generateXml();
        $layout->generateElements();
    }

    /**
     * The observer the storefront's event configuration names for `layout_load_before`, as the container builds it
     *
     * @return AddActiveHandle
     */
    private function observer(): AddActiveHandle
    {
        $config = $this->objectManager->get(EventConfigInterface::class);
        self::assertInstanceOf(EventConfigInterface::class, $config);
        $observers = $config->getObservers('layout_load_before');
        $entry = $observers['hryvinskyi_cookie_consent_add_active_handle'] ?? null;
        $declared = is_array($entry) ? ($entry['instance'] ?? null) : null;
        self::assertSame(AddActiveHandle::class, is_string($declared) ? ltrim($declared, '\\') : null);
        $observer = $this->objectManager->get(AddActiveHandle::class);
        self::assertInstanceOf(AddActiveHandle::class, $observer);

        return $observer;
    }

    /**
     * The objects the container has built and keeps, by class
     *
     * @return array<array-key, mixed>
     */
    private function sharedInstances(): array
    {
        $shared = (new \ReflectionProperty(ObjectManager::class, '_sharedInstances'))->getValue($this->objectManager);
        self::assertIsArray($shared);

        return $shared;
    }
}
