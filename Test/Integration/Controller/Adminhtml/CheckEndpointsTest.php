<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunStoreInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The storefront check's admin endpoints through the real admin and container: start answers the test window's
 * address and stops the store's earlier run, status and latest read the runs back, stop ends one, a finished run
 * turns stale after a change to a setting the settings document carries, and a user without the check's resource is
 * refused (the parent's access tests, on the status endpoint)
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class CheckEndpointsTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const START = 'backend/cookieconsent/check/start';
    private const STATUS = 'backend/cookieconsent/check/status';
    private const STOP = 'backend/cookieconsent/check/stop';
    private const LATEST = 'backend/cookieconsent/check/latest';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::check';

    /**
     * @var string
     */
    protected $uri = self::STATUS;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['run_id' => 1]);
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testStartAnswersTheTestWindowAndASecondStartStopsTheFirst(): void
    {
        $this->allowOnly(['Hryvinskyi_CookieConsent::check']);
        $first = $this->post(self::START, ['store_id' => $this->storeId()]);

        $address = $this->at($first, 'address');
        self::assertIsString($address);
        self::assertMatchesRegularExpression(
            '~\?consent_test=1#hryvinskyi-consent-check=[A-Za-z0-9_-]{43}$~',
            $address
        );
        self::assertSame('running', $this->at($first, 'run', 'outcome'));

        $second = $this->post(self::START, ['store_id' => $this->storeId()]);
        self::assertNotSame($this->at($first, 'run', 'run_id'), $this->at($second, 'run', 'run_id'));
        self::assertSame(
            'stopped',
            $this->at($this->post(self::STATUS, ['run_id' => $this->at($first, 'run', 'run_id')]), 'outcome')
        );
    }

    public function testStartIsRefusedForAnUnknownStore(): void
    {
        self::assertSame(['error' => 'unknown_store'], $this->post(self::START, ['store_id' => 999999], 400));
    }

    public function testStatusIsRefusedForAnUnknownRun(): void
    {
        self::assertSame(['error' => 'unknown_run'], $this->post(self::STATUS, ['run_id' => 999999], 400));
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testStopEndsTheRunAndLatestReadsTheNewestFinishedOne(): void
    {
        $runId = $this->at($this->post(self::START, ['store_id' => $this->storeId()]), 'run', 'run_id');

        self::assertSame('stopped', $this->at($this->post(self::STOP, ['run_id' => $runId]), 'outcome'));
        self::assertSame(['run' => null], $this->post(self::LATEST, ['store_id' => $this->storeId()]));

        $finished = $this->finishedRun();
        $latest = $this->post(self::LATEST, ['store_id' => $this->storeId()]);
        self::assertSame($finished, $this->at($latest, 'run', 'run_id'));
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testAFinishedRunTurnsStaleAfterAChangeToASettingTheDocumentCarries(): void
    {
        $runId = $this->finishedRun();
        self::assertFalse($this->at($this->post(self::STATUS, ['run_id' => $runId]), 'stale'));

        $config = $this->testObjectManager()->get(MutableScopeConfigInterface::class);
        self::assertInstanceOf(MutableScopeConfigInterface::class, $config);
        $signal = $config->isSetFlag(ConsentSettings::XML_PATH_PRIVACY_SIGNAL, ScopeInterface::SCOPE_STORE, 'default');
        $config->setValue(
            ConsentSettings::XML_PATH_PRIVACY_SIGNAL,
            $signal ? '0' : '1',
            ScopeInterface::SCOPE_STORE,
            'default'
        );

        self::assertTrue($this->at($this->post(self::STATUS, ['run_id' => $runId]), 'stale'));
    }

    /**
     * Start a run through the endpoint and finish it through the store, as its last report would
     *
     * @return int the run's id
     */
    private function finishedRun(): int
    {
        $runId = $this->at($this->post(self::START, ['store_id' => $this->storeId()]), 'run', 'run_id');
        self::assertIsInt($runId);
        $runs = $this->testObjectManager()->get(CheckRunStoreInterface::class);
        self::assertInstanceOf(CheckRunStoreInterface::class, $runs);
        $runs->update($runId, static function (CheckRun $run): void {
            $run->finish([], time());
        });

        return $runId;
    }

    /**
     * The id of the default store view
     *
     * @return int
     */
    private function storeId(): int
    {
        $stores = $this->testObjectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $stores);

        return (int) $stores->getStore('default')->getId();
    }
}
