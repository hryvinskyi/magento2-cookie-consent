<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Cron;

use Hryvinskyi\CookieConsent\Cron\CleanExports;
use Hryvinskyi\CookieConsent\Cron\ExportRecords;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The cron scheduler knows the export run every minute in a group of its own, and the cleaning every hour; both
 * jobs resolve through the real container
 */
#[AppArea('crontab')]
class ExportRecordsTest extends TestCase
{
    private const GROUP = 'hryvinskyi_cookie_consent_export';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testTheSchedulerKnowsBothJobs(): void
    {
        $config = $this->objectManager->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $group = $config->getJobs()[self::GROUP] ?? null;
        self::assertIsArray($group);

        $export = $group['hryvinskyi_cookie_consent_export_records'] ?? null;
        self::assertIsArray($export);
        self::assertSame(ExportRecords::class, $export['instance'] ?? null);
        self::assertSame('execute', $export['method'] ?? null);
        self::assertSame('* * * * *', $export['schedule'] ?? null);

        $clean = $group['hryvinskyi_cookie_consent_clean_exports'] ?? null;
        self::assertIsArray($clean);
        self::assertSame(CleanExports::class, $clean['instance'] ?? null);
        self::assertSame('execute', $clean['method'] ?? null);
        self::assertSame('37 * * * *', $clean['schedule'] ?? null);
    }

    public function testBothJobsResolveThroughTheContainer(): void
    {
        self::assertInstanceOf(ExportRecords::class, $this->objectManager->create(ExportRecords::class));
        self::assertInstanceOf(CleanExports::class, $this->objectManager->create(CleanExports::class));
    }
}
