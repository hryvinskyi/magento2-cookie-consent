<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Overview;

use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Overview's choices endpoint through the real admin, over decisions seeded for today's UTC day: the period's
 * split for every store view and for one, and the refusal of a period or store view the page does not offer
 *
 * The parent class adds the access tests for the Overview's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class OverviewChoicesTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const CHOICES = 'backend/cookieconsent/overview/choices';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::overview';

    /**
     * @var string
     */
    protected $uri = self::CHOICES . '/days/7';

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testAnswersThePeriodsChoicesForEveryStoreViewAndForOne(): void
    {
        $tables = Bootstrap::getObjectManager()->get(StatisticsTables::class);
        self::assertInstanceOf(StatisticsTables::class, $tables);
        $decisions = ['accept_all' => 6, 'custom' => 2, 'reject_all' => 2, 'gpc' => 3, 'withdraw' => 4];
        foreach ($decisions as $method => $count) {
            $tables->insertStat(StatTables::DECISION_TABLE, gmdate('Y-m-d'), $this->storeViewId(), $method, $count);
        }

        $all = $this->read(self::CHOICES, ['days' => '30', 'store' => '']);
        self::assertSame(30, $this->at($all, 'choices', 'days'));
        self::assertNull($this->at($all, 'choices', 'storeId'));
        self::assertSame(
            [6, 2, 2, 3],
            [
                $this->at($all, 'choices', 'split', 'acceptAll'),
                $this->at($all, 'choices', 'split', 'custom'),
                $this->at($all, 'choices', 'split', 'rejectAll'),
                $this->at($all, 'choices', 'split', 'privacySignal'),
            ],
            'withdrawals are no part of the split'
        );
        self::assertContains($this->at($all, 'choices', 'basis'), ['visits', 'decisions']);
        self::assertCount(30, (array) $this->at($all, 'choices', 'buckets'));

        $one = $this->read(self::CHOICES, ['days' => '7', 'store' => (string) $this->storeViewId()]);
        self::assertSame($this->storeViewId(), $this->at($one, 'choices', 'storeId'));
        self::assertSame([], $this->at($one, 'choices', 'stores'));
    }

    public function testRefusesAPeriodOrStoreViewThePageDoesNotOffer(): void
    {
        self::assertSame(['error' => 'unknown_period'], $this->read(self::CHOICES, ['days' => '14'], 400));
        self::assertSame(
            ['error' => 'unknown_store'],
            $this->read(self::CHOICES, ['days' => '7', 'store' => '0'], 400)
        );
    }
}
