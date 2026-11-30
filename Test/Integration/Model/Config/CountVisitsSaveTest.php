<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Config;

use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Magento\Config\Model\Config;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The visit counting switch saved through the platform's configuration save model, as the settings page saves it:
 * switching it on records when counting started, switching it off forgets that
 *
 * The switch lives in the Observed group and keeps its value under the statistics path. The setting's row and the
 * milestone are written inside the test's isolating transaction, which takes them back; the setting is deleted again
 * and the configuration reloaded after every test, so no later test reads it.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class CountVisitsSaveTest extends TestCase
{
    private const SECTION = 'hryvinskyi_cookie_consent';
    private const GROUP = 'observations';
    private const FIELD = 'count_visits';

    protected function tearDown(): void
    {
        self::service(WriterInterface::class)->delete(VisitSettings::XML_PATH_COUNT_VISITS);
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    public function testSwitchingCountingOnRecordsWhenItStarted(): void
    {
        $this->save('0');
        $before = time();

        $this->save('1');

        $since = $this->statistics()->countingSince();
        self::assertNotNull($since);
        self::assertGreaterThanOrEqual($before, $since);
        self::assertLessThanOrEqual(time(), $since);
        self::assertTrue(self::service(VisitSettingsInterface::class)->isCounting());
    }

    public function testSavingCountingOnAgainKeepsWhenItStarted(): void
    {
        $this->save('0');
        $this->save('1');
        $milestones = self::service(MilestonesInterface::class);
        $milestones->record(VisitSettingsInterface::COUNTING_SINCE, 1000000000);

        $this->save('1');

        self::assertSame(1000000000, $this->statistics()->countingSince());
    }

    public function testSwitchingCountingOffForgetsWhenItStarted(): void
    {
        $this->save('0');
        $this->save('1');

        $this->save('0');

        self::assertNull($this->statistics()->countingSince());
        self::assertNull(self::service(MilestonesInterface::class)->get(VisitSettingsInterface::COUNTING_SINCE));
        self::assertFalse(self::service(VisitSettingsInterface::class)->isCounting());
    }

    /**
     * Save the switch at the default scope through the configuration save model
     *
     * @param string $value
     * @return void
     */
    private function save(string $value): void
    {
        $config = Bootstrap::getObjectManager()->create(Config::class, [
            'data' => [
                'section' => self::SECTION,
                'website' => null,
                'store' => null,
                'groups' => [self::GROUP => ['fields' => [self::FIELD => ['value' => $value]]]],
            ],
        ]);
        self::assertInstanceOf(Config::class, $config);
        $config->save();
    }

    private function statistics(): VisitStatisticsInterface
    {
        return self::service(VisitStatisticsInterface::class);
    }

    /**
     * A shared instance from the container, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
