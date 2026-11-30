<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront;

use Hryvinskyi\CookieConsent\Model\Check\CheckLoop;
use Hryvinskyi\CookieConsent\Model\Check\CheckStatusInterface;
use Hryvinskyi\CookieConsent\Model\Check\ReportCheckInterface;
use Hryvinskyi\CookieConsent\Model\Check\StartCheckInterface;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\CheckSection;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\CheckContract;
use Laminas\Http\Headers;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The storefront check of a store view that shares its website's address — the second store view of the default
 * website, without an address of its own and with store codes kept out of addresses — through the real container
 *
 * Every address the check hands out for that store view names it with the platform's store parameter: the test
 * window's, the wizard's test address, each page the agent is sent to, the page's report endpoint, and the runtime
 * script's, so the platform serves that store view and not the website's default. The website's default store view
 * is reached by its address alone and gets no parameter. A report taken in another store view than the run's — the
 * platform served the test window another store view — stops the run as `other_store` instead of judging one store
 * view by another; a report taken in the run's own store view goes on as usual.
 */
#[AppArea('frontend')]
#[AppIsolation(true)]
#[DbIsolation(true)]
#[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
class CheckSharedAddressTest extends AbstractController
{
    private const SECOND = 'fixture_second_store';
    private const REPORT = 'cookie-consent/check/report';
    private const NAMED = StoreManagerInterface::PARAM_NAME . '=' . self::SECOND;

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testEveryAddressOfTheStoreViewNamesItAndTheDefaultStoreViewsNone(): void
    {
        $second = $this->storeId(self::SECOND);
        $default = $this->storeId('default');
        $start = $this->service(StartCheckInterface::class);

        $address = $start->start($second, 1)['address'];
        self::assertStringContainsString(
            '?' . TestModeRequestInterface::PARAM . '=1&' . self::NAMED . '#' . StartCheckInterface::FRAGMENT . '=',
            $address
        );
        self::assertStringNotContainsString(StoreManagerInterface::PARAM_NAME, $start->start($default, 1)['address']);

        $runtime = $this->service(RuntimeAddressesInterface::class);
        self::assertStringEndsWith('?' . self::NAMED, $runtime->script($second, 'fingerprint'));
        self::assertStringEndsWith('?' . self::NAMED, $runtime->endpoints($second)['declaration']);
        self::assertStringNotContainsString(
            StoreManagerInterface::PARAM_NAME,
            $runtime->script($default, 'fingerprint')
        );
    }

    #[AppArea('adminhtml')]
    public function testTheWizardsTestAddressOfTheStoreViewNamesIt(): void
    {
        $stores = [];
        foreach ($this->service(CheckSection::class)->getData()['stores'] as $store) {
            $stores[$store['scope']] = $store['address'];
        }

        self::assertStringEndsWith(
            '?consent_test=1&' . self::NAMED,
            $stores['store:' . $this->storeId(self::SECOND)] ?? ''
        );
        self::assertStringEndsWith('?consent_test=1', $stores['store:' . $this->storeId('default')] ?? '');
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testTheTestPageOfTheStoreViewReportsInThatStoreView(): void
    {
        $request = $this->service(RequestInterface::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setParam(TestModeRequestInterface::PARAM, TestModeRequestInterface::ENTER);

        $document = json_decode(
            $this->service(SettingsDocumentInterface::class)->forStore($this->storeId(self::SECOND)),
            true
        );

        self::assertIsArray($document);
        $endpoints = $document['endpoints'] ?? null;
        self::assertIsArray($endpoints);
        self::assertIsString($endpoints['check'] ?? null);
        self::assertStringEndsWith(self::REPORT . '?' . self::NAMED, $endpoints['check']);
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, self::SECOND)]
    public function testAReportTakenInTheRunsStoreViewSendsTheAgentOnWithTheStoreNamed(): void
    {
        [$runId, $token] = $this->start(self::SECOND);

        $answer = $this->report($token, $this->startReport(), self::SECOND);

        $instruction = $answer['instruction'] ?? null;
        self::assertIsArray($instruction);
        self::assertSame('visit', $instruction['do'] ?? null);
        self::assertSame('/?' . self::NAMED, $instruction['path'] ?? null);
        self::assertSame('running', $this->service(CheckStatusInterface::class)->status($runId)['outcome']);
    }

    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    #[Config(Store::XML_PATH_USE_REWRITES, '1', ScopeInterface::SCOPE_STORE, self::SECOND)]
    public function testAReportTakenInAnotherStoreViewStopsTheRunAsOtherStore(): void
    {
        [$runId, $token] = $this->start(self::SECOND);

        $answer = $this->report($token, $this->startReport(), 'default');

        self::assertSame(['do' => CheckLoop::FINISH], $answer['instruction'] ?? null);
        $status = $this->service(CheckStatusInterface::class)->status($runId);
        self::assertSame('stopped', $status['outcome']);
        self::assertSame(CheckLoop::OTHER_STORE, $status['error']);
    }

    /**
     * The agent's first report, as the shared contract writes it
     *
     * @return array<string, mixed>
     */
    private function startReport(): array
    {
        return (new CheckContract())->loop()[0]['body'];
    }

    /**
     * Start a run of a store view and read its token out of the test window's address
     *
     * @param string $code
     * @return array{0: int, 1: string}
     */
    private function start(string $code): array
    {
        $started = $this->service(StartCheckInterface::class)->start($this->storeId($code), 1);
        $fragment = '#' . StartCheckInterface::FRAGMENT . '=';
        $token = substr($started['address'], (int) strpos($started['address'], $fragment) + strlen($fragment));
        self::assertSame(43, strlen($token));

        return [$started['run']['run_id'], $token];
    }

    /**
     * POST a report as the agent does, served in a store view, and decode the JSON answer
     *
     * The platform picks the store view of a request before the controller runs; the test sets it the same way.
     *
     * @param string $token
     * @param array<string, mixed> $body
     * @param string $servedIn the code of the store view the request is served in
     * @return array<mixed>
     */
    private function report(string $token, array $body, string $servedIn): array
    {
        $this->service(StoreManagerInterface::class)->setCurrentStore($servedIn);
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $headers = $request->getHeaders();
        self::assertInstanceOf(Headers::class, $headers);
        $headers->addHeaderLine(ReportCheckInterface::TOKEN_HEADER, $token);
        $headers->addHeaderLine('Content-Type', 'application/json');
        $request->setContent((string) json_encode($body, JSON_THROW_ON_ERROR));

        $this->dispatch(self::REPORT);

        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(200, $response->getHttpResponseCode(), (string) $response->getBody());
        $answer = json_decode((string) $response->getBody(), true);
        self::assertIsArray($answer, (string) $response->getBody());

        return $answer;
    }

    /**
     * The id of a store view by its code
     *
     * @param string $code
     * @return int
     */
    private function storeId(string $code): int
    {
        return (int) $this->service(StoreManagerInterface::class)->getStore($code)->getId();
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
