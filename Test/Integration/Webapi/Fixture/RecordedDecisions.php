<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture;

use Hryvinskyi\CookieConsent\Api\ConsentRecorderInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Magento\Framework\Event\Config\Data as EventConfigData;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Assert;

/**
 * An observer of the recorded-decision event, registered for one test: keeps every record it is handed
 *
 * It joins the event configuration of the current area in memory only — nothing is written to a configuration
 * file or a cache — so it is gone with the application the test ran in.
 */
class RecordedDecisions implements ObserverInterface
{
    private const NAME = 'hryvinskyi_cookie_consent_integration_recorded_decisions';

    /**
     * @var list<ConsentRecordInterface>
     */
    public array $records = [];

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $record = $observer->getEvent()->getData('record');
        Assert::assertInstanceOf(ConsentRecordInterface::class, $record);
        $this->records[] = $record;
    }

    /**
     * Register the shared observer for the event in the current area, and return it
     *
     * @return self
     */
    public static function listen(): self
    {
        $objectManager = Bootstrap::getObjectManager();
        $config = $objectManager->get(EventConfigData::class);
        Assert::assertInstanceOf(EventConfigData::class, $config);
        // The area's own observers are read first, so that registering this one does not stand in for them
        $config->get(ConsentRecorderInterface::EVENT_RECORDED);
        $config->merge([
            ConsentRecorderInterface::EVENT_RECORDED => [
                self::NAME => [
                    'name' => self::NAME,
                    'instance' => self::class,
                    'disabled' => false,
                    'shared' => true,
                ],
            ],
        ]);

        $observer = $objectManager->get(self::class);
        Assert::assertInstanceOf(self::class, $observer);

        return $observer;
    }
}
