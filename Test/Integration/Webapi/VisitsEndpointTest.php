<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecorder;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatVisit;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\VisitsEndpointClient;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Webapi\Rest\Response as RestResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The visits endpoint end to end: an anonymous POST goes through the platform's REST front controller — its router,
 * the input processor, the error processor — to the service, the throttle and the daily visit counts
 *
 * Each test runs in a fresh application, because the REST response the platform shares keeps every error it was
 * given; a refused request is therefore the last one of its test. The counts are added in one statement inside the
 * test's isolating transaction, which takes them back; the throttle counters the requests made are removed and the
 * request's server values put back after every test. The module, the counting, the sample and the limits are set by
 * configuration fixtures the framework takes back.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class VisitsEndpointTest extends TestCase
{
    private const STORE = 'default';

    /**
     * @var VisitsEndpointClient
     */
    private VisitsEndpointClient $client;

    protected function setUp(): void
    {
        $this->client = new VisitsEndpointClient();
    }

    protected function tearDown(): void
    {
        $this->client->forget();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.1')]
    public function testAReportRaisesTodaysCountOfTheStoreAndKindByTheWeight(): void
    {
        $before = $this->todays('returning');

        $response = $this->client->post(self::STORE, ['kind' => 'returning']);

        $this->assertAccepted($response);
        self::assertSame($before + 10, $this->todays('returning'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.01')]
    public function testTwoReportsAddUp(): void
    {
        $before = $this->todays('asked');

        $this->assertAccepted($this->client->post(self::STORE, ['kind' => 'asked']));
        $this->assertAccepted($this->client->post(self::STORE, ['kind' => 'asked']));

        self::assertSame($before + 200, $this->todays('asked'));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    public function testAnUnknownKindIsABadRequestThatDoesNotEchoItAndCountsNothing(): void
    {
        $before = $this->allToday();

        $response = $this->client->post(self::STORE, ['kind' => 'curious_bot']);

        self::assertSame(400, $this->client->statusOf($response));
        self::assertStringNotContainsString('curious_bot', $this->client->messageOf($response));
        self::assertSame($before, $this->allToday());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
    public function testWithCountingOffTheReportIsAcceptedAndNothingIsWritten(): void
    {
        $before = $this->allToday();

        $response = $this->client->post(self::STORE, ['kind' => 'asked']);

        $this->assertAccepted($response);
        self::assertSame($before, $this->allToday());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    public function testWithTheModuleOffForTheStoreTheReportIsAcceptedAndNothingIsWritten(): void
    {
        $before = $this->allToday();

        $response = $this->client->post(self::STORE, ['kind' => 'asked']);

        $this->assertAccepted($response);
        self::assertSame($before, $this->allToday());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    #[Config(VisitSettings::XML_PATH_CLIENT_LIMIT, '1')]
    public function testACallerOverItsLimitIsTooManyRequestsAndTheDecisionsBucketIsUntouched(): void
    {
        $subject = $this->client->subjectOf();
        $first = $this->client->post(self::STORE, ['kind' => 'asked']);
        $this->assertAccepted($first);

        $response = $this->client->post(self::STORE, ['kind' => 'asked']);

        self::assertSame(429, $this->client->statusOf($response));
        self::assertFalse(
            $this->client->isCounted(ConsentRecorder::CLIENT_BUCKET, $subject),
            'A visit report never counts against the room a decision needs.'
        );
    }

    /**
     * Today's (UTC) visits of the default store and the kind, as stored
     *
     * @param string $kind
     * @return int
     */
    private function todays(string $kind): int
    {
        $resource = self::service(ResourceConnection::class);
        $connection = $resource->getConnection();
        return (int) $connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName(StatVisit::TABLE), [StatVisit::VISITS])
                ->where(StatVisit::DAY . ' = ?', gmdate('Y-m-d'))
                ->where(StatVisit::STORE_ID . ' = ?', $this->storeId())
                ->where(StatVisit::KIND . ' = ?', $kind)
        );
    }

    /**
     * Every count of today, by store and kind
     *
     * @return array<array-key, mixed>
     */
    private function allToday(): array
    {
        $resource = self::service(ResourceConnection::class);
        $connection = $resource->getConnection();

        return $connection->fetchAll(
            $connection->select()
                ->from($resource->getTableName(StatVisit::TABLE))
                ->where(StatVisit::DAY . ' = ?', gmdate('Y-m-d'))
                ->order([StatVisit::STORE_ID, StatVisit::KIND])
        );
    }

    /**
     * Assert the report was answered 200 with `true`
     *
     * @param RestResponse $response
     * @return void
     */
    private function assertAccepted(RestResponse $response): void
    {
        self::assertSame(200, $this->client->statusOf($response), (string) $response->getBody());
        self::assertTrue(json_decode((string) $response->getBody(), true, 4, JSON_THROW_ON_ERROR));
    }

    private function storeId(): int
    {
        return (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
    }

    /**
     * A shared instance from the container of the current area, of the class asked for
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
