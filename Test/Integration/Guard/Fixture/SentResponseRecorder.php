<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Guard\Fixture;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\Config\Data as EventConfigData;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\Assert;

/**
 * Keeps the response the application is about to send: an observer of the event raised right before sending it
 *
 * The response a page-cache hit sends is the one the cache built, not the one a controller test reads, so this is
 * where a test sees what the hit answered. {@see self::plant()} adds it to the current area's event configuration
 * as the shared instance the invoker asks for and returns it; {@see self::uproot()} disables that entry and removes
 * the instance.
 */
class SentResponseRecorder implements ObserverInterface
{
    public const EVENT = 'controller_front_send_response_before';
    public const NAME = 'hryvinskyi_cookie_consent_guard_test_sent_response';

    /**
     * @var HttpResponse|null
     */
    private ?HttpResponse $sent = null;

    /**
     * Keep the response about to be sent
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $response = $observer->getEvent()->getData('response');
        $this->sent = $response instanceof HttpResponse ? $response : null;
    }

    /**
     * The response the last dispatch sent
     *
     * @return HttpResponse
     */
    public function sent(): HttpResponse
    {
        Assert::assertNotNull($this->sent, 'No HTTP response was sent since the recorder was planted.');

        return $this->sent;
    }

    /**
     * Start every dispatch of the current area recording what it sends, and return the recorder
     *
     * @return self
     */
    public static function plant(): self
    {
        $objectManager = self::objectManager();
        $recorder = $objectManager->create(self::class);
        Assert::assertInstanceOf(self::class, $recorder);
        $objectManager->addSharedInstance($recorder, self::class);
        self::events()->merge([
            self::EVENT => [self::NAME => ['instance' => self::class, 'name' => self::NAME, 'disabled' => false]],
        ]);

        return $recorder;
    }

    /**
     * Stop it recording: its configuration entry is disabled and its instance removed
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
