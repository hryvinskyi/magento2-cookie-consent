<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Attention;

use Hryvinskyi\CookieConsent\Api\AttentionItemsInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Attention\AttentionItems;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StrictGuardWaitingItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\UnreviewedTrackersItem;
use Hryvinskyi\CookieConsent\Model\Attention\UnreviewedTrackerCountInterface;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettings;
use Hryvinskyi\CookieConsent\Model\Observation\ReportRowsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The attention list through the real container answers the module's two items from a tracker declared without
 * review, a waiting name and the guard's mode
 *
 * The tracker and the waiting name carry a prefix no real name has and are written inside the test's isolating
 * transaction, which takes them back; the guard's mode is deleted again and the configuration reloaded after every
 * test, so no later test reads it.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class AttentionItemsTest extends TestCase
{
    private const PREFIX = '_overview_attention_';

    protected function setUp(): void
    {
        $resource = self::service(ResourceConnection::class);
        $resource->getConnection()->insert($resource->getTableName(Tracker::TABLE), [
            'pattern' => self::PREFIX . 'tracker',
            'storage_kind' => StorageKind::Cookie->value,
            'category_code' => 'statistics',
            'origin' => 'manual',
            'is_reviewed' => 0,
        ]);
        self::service(ReportRowsInterface::class)->insert(
            StorageKind::Cookie,
            self::PREFIX . 'waiting',
            Evidence::Browser,
            '2001-05-08',
            '/',
            ''
        );
    }

    protected function tearDown(): void
    {
        self::service(WriterInterface::class)->delete(GuardSettings::XML_PATH_MODE);
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    public function testTheContainerAnswersThePublishedListWithTheCollector(): void
    {
        self::assertInstanceOf(AttentionItems::class, self::service(AttentionItemsInterface::class));
    }

    public function testAStrictGuardWithWaitingNamesAndAnUnreviewedTrackerAreBothListedErrorFirst(): void
    {
        $this->guard('strict');
        $unreviewed = self::service(UnreviewedTrackerCountInterface::class)->count();
        $waiting = self::service(ReportRowsInterface::class)->countWaiting();

        $items = $this->byCode(self::service(AttentionItemsInterface::class)->forStore());

        $strict = $items[StrictGuardWaitingItem::CODE] ?? null;
        self::assertNotNull($strict);
        self::assertSame(AttentionSeverity::Error, $strict->getSeverity());
        self::assertSame(
            (string) ($waiting === 1
                ? __('1 name is refused until it is declared')
                : __('%1 names are refused until they are declared', $waiting)),
            $strict->getTitle()
        );
        $tracker = $items[UnreviewedTrackersItem::CODE] ?? null;
        self::assertNotNull($tracker);
        self::assertSame(AttentionSeverity::Warning, $tracker->getSeverity());
        self::assertSame(
            (string) ($unreviewed === 1
                ? __('1 tracker was added automatically and is not reviewed')
                : __('%1 trackers were added automatically and are not reviewed', $unreviewed)),
            $tracker->getTitle()
        );
        self::assertSame(['tab' => 'declared'], $tracker->getActionParams());
        $codes = array_keys($items);
        self::assertLessThan(
            array_search(UnreviewedTrackersItem::CODE, $codes, true),
            array_search(StrictGuardWaitingItem::CODE, $codes, true)
        );
    }

    public function testAGuardThatIsNotStrictListsNoRefusedNames(): void
    {
        $this->guard('declared');

        $items = $this->byCode(self::service(AttentionItemsInterface::class)->forStore(1));

        self::assertArrayNotHasKey(StrictGuardWaitingItem::CODE, $items);
        self::assertArrayHasKey(UnreviewedTrackersItem::CODE, $items);
    }

    /**
     * Store the guard's mode at the default scope
     *
     * @param string $mode
     * @return void
     */
    private function guard(string $mode): void
    {
        self::service(WriterInterface::class)->save(GuardSettings::XML_PATH_MODE, $mode);
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    /**
     * The items by code, in the list's order
     *
     * @param list<AttentionItemInterface> $items
     * @return array<string, AttentionItemInterface>
     */
    private function byCode(array $items): array
    {
        $byCode = [];
        foreach ($items as $item) {
            $byCode[$item->getCode()] = $item;
        }

        return $byCode;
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
