<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture;

use Magento\Framework\Event\Config\Data as EventConfigData;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\Assert;

/**
 * Store code that writes cookies inside a dispatched storefront request: an observer of the event every action
 * dispatch raises, writing its names through the container's cookie manager
 *
 * {@see self::plant()} adds it to the current area's event configuration as the shared instance the invoker asks
 * for; {@see self::uproot()} disables that entry and removes the instance, so no later request runs it.
 */
class CookieWritingObserver implements ObserverInterface
{
    public const EVENT = 'controller_action_predispatch';
    public const NAME = 'hryvinskyi_cookie_consent_guard_test_writer';

    /**
     * @param CookieManagerInterface $cookies
     * @param list<string> $names the cookies it writes, each with the guard test's value
     */
    public function __construct(private readonly CookieManagerInterface $cookies, private readonly array $names = [])
    {
    }

    /**
     * Write every name
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        foreach ($this->names as $name) {
            unset($_COOKIE[$name]);
            $this->cookies->setPublicCookie($name, GuardScene::VALUE);
        }
    }

    /**
     * Make every dispatched action of the current area write these names
     *
     * @param list<string> $names
     * @return void
     */
    public static function plant(array $names): void
    {
        $objectManager = self::objectManager();
        $writer = $objectManager->create(self::class, ['names' => $names]);
        Assert::assertInstanceOf(self::class, $writer);
        $objectManager->addSharedInstance($writer, self::class);
        self::events()->merge([
            self::EVENT => [self::NAME => ['instance' => self::class, 'name' => self::NAME, 'disabled' => false]],
        ]);
    }

    /**
     * Stop it writing: its configuration entry is disabled and its instance removed
     *
     * @return void
     */
    public static function uproot(): void
    {
        self::events()->merge([self::EVENT => [self::NAME => ['disabled' => true]]]);
        self::objectManager()->removeSharedInstance(self::class);
    }

    /**
     * The event configuration of the current area
     *
     * @return EventConfigData
     */
    private static function events(): EventConfigData
    {
        $events = self::objectManager()->get(EventConfigData::class);
        Assert::assertInstanceOf(EventConfigData::class, $events);

        return $events;
    }

    /**
     * The sandbox's object manager
     *
     * @return TestObjectManager
     */
    private static function objectManager(): TestObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        Assert::assertInstanceOf(TestObjectManager::class, $objectManager);

        return $objectManager;
    }
}
