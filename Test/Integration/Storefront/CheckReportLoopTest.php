<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckStatusInterface;
use Hryvinskyi\CookieConsent\Model\Check\ReportCheckInterface;
use Hryvinskyi\CookieConsent\Model\Check\StartCheckInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\CheckRun as CheckRunResource;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\CheckContract;
use Laminas\Http\Headers;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The storefront check's loop through the real report controller: a run started through the container, a scripted
 * agent posting the shared contract's reports one by one with the token in its header, and the run's status after:
 * finished, with the six results the contract expects; an unknown token and a report out of order refused
 *
 * The record of the last decision is written beforehand as the storefront writes a test decision, under the
 * contract's consent id, so the record check finds it. Test mode is on, the store opts in and respects the privacy
 * signal, as the contract's run does, and its addresses carry no script name, so its home page is `/`.
 *
 * A report refused as out of order rolls back the transaction it opened. Inside the test's own transaction that
 * rollback would leave the connection unusable for the rest of the test, so the refusal test runs outside it and
 * deletes its run.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class CheckReportLoopTest extends AbstractController
{
    private const REPORT = 'cookie-consent/check/report';

    /** @var CheckContract */
    private CheckContract $contract;

    /** @var list<int> the runs a test outside the test transaction started */
    private array $startedRunIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->contract = new CheckContract();
    }

    protected function tearDown(): void
    {
        if ($this->startedRunIds !== []) {
            $resource = $this->service(ResourceConnection::class);
            $resource->getConnection()->delete(
                $resource->getTableName(CheckRunResource::TABLE),
                [CheckRunResource::ID . ' IN (?)' => $this->startedRunIds]
            );
            $this->startedRunIds = [];
        }
        parent::tearDown();
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    #[Config(ConsentSettings::XML_PATH_MODEL, 'opt_in', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(ConsentSettings::XML_PATH_PRIVACY_SIGNAL, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheContractsLoopFinishesTheRunWithItsSixResults(): void
    {
        [$runId, $token] = $this->start();
        $this->recordTheLastDecision();

        foreach ($this->contract->loop() as $index => $exchange) {
            self::assertSame(
                $exchange['answer'],
                $this->report($token, $exchange['body'], 200),
                'The answer to report ' . $index
            );
        }

        $status = $this->service(CheckStatusInterface::class)->status($runId);
        self::assertSame('finished', $status['outcome']);
        self::assertSame(
            $this->contract->results(),
            array_map(static fn (array $result): string => $result['status'], $status['results'])
        );
        self::assertSame(['/', '/gear.html'], $status['pages']);
        self::assertFalse($status['stale']);
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    #[Config(ConsentSettings::XML_PATH_MODEL, 'opt_in', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(ConsentSettings::XML_PATH_PRIVACY_SIGNAL, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[DbIsolation(false)]
    public function testAnUnknownTokenAndAReportOutOfOrderAreRefused(): void
    {
        [$runId, $token] = $this->start();
        $this->startedRunIds[] = $runId;
        $refused = $this->contract->refused();
        self::assertSame($refused['answer'], $this->report($refused['token'], $refused['body'], $refused['status']));

        $loop = $this->contract->loop();
        $this->report($token, $loop[0]['body'], 200);
        $outOfOrder = $this->contract->outOfOrder();
        self::assertSame(
            $outOfOrder['answer'],
            $this->report($token, $outOfOrder['body'], $outOfOrder['status'])
        );
        self::assertSame($loop[1]['answer'], $this->report($token, $loop[1]['body'], 200));
    }

    /**
     * Start a run of the default store view and read its token out of the test window's address
     *
     * @return array{0: int, 1: string}
     */
    private function start(): array
    {
        $started = $this->service(StartCheckInterface::class)->start($this->storeId(), 1);
        $fragment = '#' . StartCheckInterface::FRAGMENT . '=';
        $token = substr($started['address'], (int) strpos($started['address'], $fragment) + strlen($fragment));
        self::assertSame(43, strlen($token));

        return [$started['run']['run_id'], $token];
    }

    /**
     * Store the record of the contract's last decision, as the storefront stores a test decision
     *
     * @return void
     */
    private function recordTheLastDecision(): void
    {
        $storeId = $this->storeId();
        $policy = $this->service(StorefrontPolicyInterface::class)->forStore($storeId);
        $record = $this->service(ConsentRecordFactoryInterface::class)->create(
            $this->contract->recordedConsentId(),
            $storeId,
            $policy->getHash() !== '' ? $policy->getHash() : str_repeat('a', 64),
            $policy->getRevision(),
            DecisionMethod::AcceptAll,
            $policy->getCodes(),
            time(),
            time(),
            'Check agent',
            null,
            null,
            true,
            '/',
            DecisionSource::Banner
        );
        $this->service(ConsentRecordStoreInterface::class)->insertOrFind($record);
    }

    /**
     * POST a report as the agent does, in a fresh exchange, and decode the JSON answer
     *
     * @param string $token
     * @param array<string, mixed> $body
     * @param int $status the status the answer must have
     * @return array<mixed>
     */
    private function report(string $token, array $body, int $status): array
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->_resetState();
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        $request->setMethod(HttpRequest::METHOD_POST);
        $headers = $request->getHeaders();
        self::assertInstanceOf(Headers::class, $headers);
        $headers->addHeaderLine(ReportCheckInterface::TOKEN_HEADER, $token);
        $headers->addHeaderLine('Content-Type', 'application/json');
        $request->setContent((string) json_encode($body, JSON_THROW_ON_ERROR));
        $this->dispatch(self::REPORT);

        self::assertSame($status, $response->getHttpResponseCode(), (string) $response->getBody());
        $answer = json_decode((string) $response->getBody(), true);
        self::assertIsArray($answer, (string) $response->getBody());

        return $answer;
    }

    /**
     * The id of the default store view
     *
     * @return int
     */
    private function storeId(): int
    {
        return (int) $this->service(StoreManagerInterface::class)->getStore('default')->getId();
    }

    /**
     * A service from the container
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
