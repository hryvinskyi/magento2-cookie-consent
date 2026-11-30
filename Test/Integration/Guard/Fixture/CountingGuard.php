<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture;

use Hryvinskyi\CookieConsent\Model\Guard\CookieGuardInterface;
use Hryvinskyi\CookieConsent\Plugin\CookieWriteGuard;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\Assert;

/**
 * The container's cookie guard, counting every decision the cookie-write plugin asks of it
 *
 * {@see self::plant()} builds the plugin anew over a counting guard wrapped around the container's own and makes
 * the plugin list forget the plugin it made, so the next cookie write consults the counting guard; every answer is
 * still the real guard's. {@see self::uproot()} removes the planted plugin and makes the plugin list build the real
 * one again.
 */
class CountingGuard implements CookieGuardInterface
{
    /**
     * @var int
     */
    private int $decisions = 0;

    /**
     * @param CookieGuardInterface $guard the guard that decides
     */
    public function __construct(private readonly CookieGuardInterface $guard)
    {
    }

    /**
     * Count the decision, then let the wrapped guard make it
     *
     * @param string $name
     * @return bool
     */
    public function allows(string $name): bool
    {
        ++$this->decisions;

        return $this->guard->allows($name);
    }

    /**
     * How many decisions were asked since it was planted or last cleared
     *
     * @return int
     */
    public function decisions(): int
    {
        return $this->decisions;
    }

    /**
     * Start counting again from zero
     *
     * @return void
     */
    public function clear(): void
    {
        $this->decisions = 0;
    }

    /**
     * Make the cookie-write plugin consult a counting guard around the container's own, and return that guard
     *
     * @return self
     */
    public static function plant(): self
    {
        $objectManager = self::objectManager();
        $counting = $objectManager->create(
            self::class,
            ['guard' => $objectManager->get(CookieGuardInterface::class)]
        );
        Assert::assertInstanceOf(self::class, $counting);
        $plugin = $objectManager->create(CookieWriteGuard::class, ['guard' => $counting]);
        Assert::assertInstanceOf(CookieWriteGuard::class, $plugin);
        $objectManager->addSharedInstance($plugin, CookieWriteGuard::class);
        self::forgetPlugins();

        return $counting;
    }

    /**
     * Remove the planted plugin and make the plugin list build the real one again
     *
     * @return void
     */
    public static function uproot(): void
    {
        self::objectManager()->removeSharedInstance(CookieWriteGuard::class);
        self::forgetPlugins();
    }

    /**
     * Make the plugin list forget every plugin it made, so the next call asks the container again
     *
     * @return void
     */
    private static function forgetPlugins(): void
    {
        $pluginList = self::objectManager()->get(PluginListInterface::class);
        Assert::assertInstanceOf(PluginList::class, $pluginList);
        (new \ReflectionProperty(PluginList::class, '_pluginInstances'))->setValue($pluginList, []);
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
