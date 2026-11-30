<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture;

use Hryvinskyi\CookieConsent\Api\ObservationReportInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReport;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\Assert;

/**
 * Code that writes cookies inside a dispatched REST request: the service behind this module's observation
 * endpoint, replaced for the test by one that writes its names through the container's cookie manager and reports
 * nothing
 *
 * {@see self::plant()} makes it the shared instance the endpoint's service resolves to; {@see self::uproot()}
 * removes it, so the next request gets the module's own service again.
 */
class CookieWritingReport implements ObservationReportInterface
{
    /**
     * @param CookieManagerInterface $cookies
     * @param list<string> $names the cookies it writes, each with the guard test's value
     */
    public function __construct(private readonly CookieManagerInterface $cookies, private readonly array $names = [])
    {
    }

    /**
     * Write every name; nothing is reported
     *
     * @param string[] $names
     * @param string $storage
     * @param string $path
     * @param string $initiator
     * @param string $state
     * @param bool $first
     * @return bool
     */
    public function report(
        array $names,
        string $storage,
        string $path,
        string $initiator = '',
        string $state = '',
        bool $first = false
    ): bool {
        foreach ($this->names as $name) {
            unset($_COOKIE[$name]);
            $this->cookies->setPublicCookie($name, GuardScene::VALUE);
        }

        return true;
    }

    /**
     * Make the endpoint's service write these names
     *
     * @param list<string> $names
     * @return void
     */
    public static function plant(array $names): void
    {
        $objectManager = self::objectManager();
        $writer = $objectManager->create(self::class, ['names' => $names]);
        Assert::assertInstanceOf(self::class, $writer);
        $objectManager->addSharedInstance($writer, ObservationReport::class);
    }

    /**
     * Give the endpoint its own service back
     *
     * @return void
     */
    public static function uproot(): void
    {
        self::objectManager()->removeSharedInstance(ObservationReport::class);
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
