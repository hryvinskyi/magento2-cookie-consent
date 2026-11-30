<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Overview;

use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Overview's status endpoint through the real admin: the status card with its facts and the attention list, for
 * every store view and for one, and the refusal of a store view without a storefront
 *
 * The parent class adds the access tests for the Overview's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class OverviewStatusTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const STATUS = 'backend/cookieconsent/overview/status';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::overview';

    /**
     * @var string
     */
    protected $uri = self::STATUS;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testAnswersTheStatusAndTheAttentionListForEveryStoreViewAndForOne(): void
    {
        foreach (['', (string) $this->storeViewId()] as $store) {
            $answer = $this->read(self::STATUS, ['store' => $store]);

            self::assertIsBool($this->at($answer, 'status', 'live'), (string) json_encode($answer));
            self::assertIsInt($this->at($answer, 'status', 'revision'));
            $facts = $this->at($answer, 'status', 'facts');
            self::assertIsArray($facts);
            self::assertContains('revision', array_column($facts, 'code'));
            self::assertContains('storefront_check', array_column($facts, 'code'), 'the check is one of the facts');
            $attention = $this->at($answer, 'attention');
            self::assertIsArray($attention);
            foreach ($attention as $item) {
                self::assertIsString($this->at($item, 'action', 'url'));
                self::assertStringStartsWith('http', (string) $this->at($item, 'action', 'url'));
            }
        }
    }

    public function testRefusesAStoreViewWithoutAStorefront(): void
    {
        self::assertSame(['error' => 'unknown_store'], $this->read(self::STATUS, ['store' => '64301'], 400));
    }
}
