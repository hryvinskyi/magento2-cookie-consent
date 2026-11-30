<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Observation\FlagUndeclarableNames;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporterInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\DecisionsEndpointClient;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use Magento\Framework\Webapi\Exception as WebapiException;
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
 * The observations endpoint end to end: an anonymous POST goes through the platform's REST front controller — its
 * router, the input processor that hands the service its simple-typed arguments, the error processor — to the
 * service, the throttle and the observation inbox
 *
 * Each test runs in a fresh application, because the REST response the platform shares keeps every error it was
 * given; a refused request is therefore the last one of its test. The inbox writes nothing while a transaction is
 * open, so a test that expects a row runs without the isolating transaction and removes what it stored: every name
 * it sends carries the inbox fixture's prefix, and a row outside the prefix a test may cause is removed when it was
 * not there before. The module's cache type is switched on, emptied and put back, so no remembered name outlives a
 * test; the counter of names the inbox could not keep is put back as it was found; the throttle counters the
 * requests made are removed and the request's server values put back. Each of these runs after every test, whatever
 * the test or the steps before it did. The platform keeps the first route it matched for the life of the
 * application, so a test that calls a second endpoint makes it match again first. The module is switched on, and
 * the limits set, by configuration fixtures that the framework takes back.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(false)]
class ObservationsEndpointTest extends TestCase
{
    private const STORE = 'default';
    private const PREFIX = ObservationTableRows::PREFIX;

    /**
     * @var ObservationsEndpointClient
     */
    private ObservationsEndpointClient $client;

    /**
     * @var DecisionsEndpointClient|null
     */
    private ?DecisionsEndpointClient $decisions = null;

    /**
     * Null until the cache type was switched on, so that only a switch made is put back
     *
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $cacheType = null;

    /**
     * Whether the flag was read before the test, so that only a flag that was read is put back
     *
     * @var bool
     */
    private bool $flagRead = false;

    /**
     * What the flag held before the test, as stored; null when there was no flag
     *
     * @var array<mixed>|bool|float|int|string|null
     */
    private $flagBefore = null;

    /**
     * Rows outside the test prefix that did not exist before the test and are removed after it
     *
     * @var list<array{StorageKind, string}>
     */
    private array $foreignRows = [];

    protected function setUp(): void
    {
        $this->client = new ObservationsEndpointClient();
        $this->flagBefore = $this->flags()->getFlagData(FlagUndeclarableNames::FLAG_CODE);
        $this->flagRead = true;
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->rows()->removeTestRows();
    }

    /**
     * Put everything back, each step whatever happened in the test and in the steps before it
     *
     * @return void
     * @throws \Throwable the first step that failed, once every step has run
     */
    protected function tearDown(): void
    {
        $this->inTurn([
            fn () => $this->decisions?->forget(),
            fn () => $this->client->forget(),
            fn () => $this->rows()->removeTestRows(),
            fn () => $this->removeForeignRows(),
            fn () => $this->restoreFlag(),
            fn () => $this->cacheType?->restore(),
        ]);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAValidReportIsAcceptedAndItsNameWaitsAsABrowsersSightingWithItsPathAndHost(): void
    {
        $name = self::PREFIX . 'valid';

        $response = $this->client->post(
            self::STORE,
            $this->body([$name], 'cookie', '/women/tops.html', 'cdn.example.com')
        );

        $this->assertAccepted($response);
        $row = $this->rows()->row(StorageKind::Cookie, $name);
        self::assertNotNull($row);
        self::assertSame('waiting', $row['status']);
        self::assertSame('browser', $row['evidence']);
        self::assertSame('/women/tops.html', $row['path']);
        self::assertSame('cdn.example.com', $row['initiator']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAPathWithAQueryAndAnInitiatorThatIsNotAHostAreDroppedNotRefused(): void
    {
        $name = self::PREFIX . 'query';

        $response = $this->client->post(
            self::STORE,
            $this->body(
                [$name],
                'local_storage',
                '/checkout?email=visitor%40mail.example',
                'https://cdn.example.com/a.js'
            )
        );

        $this->assertAccepted($response);
        $row = $this->rows()->row(StorageKind::LocalStorage, $name);
        self::assertNotNull($row);
        self::assertSame('', $row['path']);
        self::assertSame('', $row['initiator']);
        self::assertSame('browser', $row['evidence']);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testANameTheServerSawItselfStaysAServerSightingWhenABrowserReportsIt(): void
    {
        $name = self::PREFIX . 'server';
        $reporter = Bootstrap::getObjectManager()->get(ObservationReporterInterface::class);
        self::assertInstanceOf(ObservationReporterInterface::class, $reporter);
        $storeId = (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
        $reporter->report($storeId, [$name], StorageKind::Cookie, Evidence::Server, '/');
        self::assertSame('server', $this->rows()->row(StorageKind::Cookie, $name)['evidence'] ?? null);

        $response = $this->client->post(self::STORE, $this->body([$name], 'cookie', '/other', 'cdn.example.com'));

        $this->assertAccepted($response);
        $row = $this->rows()->row(StorageKind::Cookie, $name);
        self::assertNotNull($row);
        self::assertSame('server', $row['evidence']);
        self::assertSame('/', $row['path'], 'The first path seen stays.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithObservationsSwitchedOffTheReportIsAcceptedAndNothingIsStored(): void
    {
        $name = self::PREFIX . 'off';

        $response = $this->client->post(self::STORE, $this->body([$name], 'cookie', '/'));

        $this->assertAccepted($response);
        self::assertNull($this->rows()->row(StorageKind::Cookie, $name));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithTheModuleOffForTheStoreTheReportIsAcceptedAndNothingIsStored(): void
    {
        $name = self::PREFIX . 'unmanaged';

        $response = $this->client->post(self::STORE, $this->body([$name], 'cookie', '/'));

        $this->assertAccepted($response);
        self::assertNull($this->rows()->row(StorageKind::Cookie, $name));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testFiftyOneNamesAreABadRequestAndNoneIsStored(): void
    {
        $names = array_map(static fn (int $at): string => self::PREFIX . 'many_' . $at, range(1, 51));

        $response = $this->client->post(self::STORE, $this->body($names, 'cookie', '/'));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertStringContainsString('"names"', $this->client->messageOf($response));
        self::assertSame(0, $this->rows()->named());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAnUnknownStorageIsABadRequestThatNamesTheFieldNotTheValue(): void
    {
        $response = $this->client->post(self::STORE, $this->body([self::PREFIX . 'flash'], 'flash_cookie', '/'));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertStringContainsString('"storage"', $this->client->messageOf($response));
        self::assertStringNotContainsString('flash_cookie', $this->client->messageOf($response));
        self::assertSame(0, $this->rows()->named());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testNamesThatAreNotAListAreABadRequestOfThePlatformNotAServerError(): void
    {
        $response = $this->client->post(
            self::STORE,
            ['names' => self::PREFIX . 'single', 'storage' => 'cookie', 'path' => '/', 'initiator' => '']
        );

        self::assertSame(400, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->named());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testABodyWithoutThePathIsABadRequestOfThePlatform(): void
    {
        $response = $this->client->post(self::STORE, ['names' => [self::PREFIX . 'nopath'], 'storage' => 'cookie']);

        self::assertSame(400, $this->client->statusOf($response));
        self::assertSame(['path'], $this->fieldsNamedBy($response));
        self::assertSame(0, $this->rows()->named());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAListNestedInsideNamesIsAServerErrorOfThePlatformBeforeTheServiceRuns(): void
    {
        $this->removeAfterwardsIfNew(StorageKind::Cookie, 'Array');
        $outer = self::PREFIX . 'outer';
        $nested = self::PREFIX . 'nested';

        $response = $this->client->post(
            self::STORE,
            ['names' => [$outer, [$nested]], 'storage' => 'cookie', 'path' => '/', 'initiator' => '']
        );

        self::assertSame(500, $this->client->statusOf($response));
        self::assertStringNotContainsString($outer, $this->client->messageOf($response));
        self::assertStringNotContainsString($nested, $this->client->messageOf($response));
        self::assertSame(0, $this->rows()->named());
        self::assertNull($this->rows()->row(StorageKind::Cookie, 'Array'), 'No name reached the inbox.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAnExtraUnknownKeyIsIgnoredByThePlatformAndNeverStored(): void
    {
        $name = self::PREFIX . 'extra';
        $body = $this->body([$name], 'cookie', '/')
            + ['evidence' => 'server', 'visitorEmail' => 'someone@example.test'];

        $response = $this->client->post(self::STORE, $body);

        $this->assertAccepted($response);
        self::assertSame('browser', $this->rows()->row(StorageKind::Cookie, $name)['evidence'] ?? null);
    }

    #[DbIsolation(true)]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_CLIENT_LIMIT, '1')]
    public function testACallerOverItsLimitIsTooManyRequestsWhileItsDecisionStillGetsThrough(): void
    {
        $first = $this->client->post(self::STORE, $this->body([self::PREFIX . 'first'], 'cookie', '/'));
        $this->assertAccepted($first);

        $this->decisions = new DecisionsEndpointClient();
        $this->client->forgetMatchedRoute();
        $decision = $this->decisions->post(
            self::STORE,
            $this->decisionBody(),
            ObservationsEndpointClient::ADDRESS
        );
        self::assertSame(200, $this->client->statusOf($decision), (string) $decision->getBody());

        $response = $this->client->post(self::STORE, $this->body([self::PREFIX . 'second'], 'cookie', '/'));

        self::assertSame(429, $this->client->statusOf($response));
    }

    /**
     * Run every step, each whatever the ones before it did; the first failure is thrown once all have run
     *
     * @param list<callable(): mixed> $steps
     * @return void
     * @throws \Throwable
     */
    private function inTurn(array $steps): void
    {
        $failure = null;
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $e) {
                $failure ??= $e;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }
    }

    /**
     * Remember to remove a row outside the test prefix after the test, when it does not exist now
     *
     * @param StorageKind $kind
     * @param string $name
     * @return void
     */
    private function removeAfterwardsIfNew(StorageKind $kind, string $name): void
    {
        if ($this->rows()->row($kind, $name) === null) {
            $this->foreignRows[] = [$kind, $name];
        }
    }

    /**
     * Remove the rows outside the test prefix that the test may have caused
     *
     * @return void
     */
    private function removeForeignRows(): void
    {
        $resource = self::service(ResourceConnection::class);
        foreach ($this->foreignRows as [$kind, $name]) {
            $resource->getConnection()->delete(
                $resource->getTableName(Observation::TABLE),
                [Observation::STORAGE_KIND . ' = ?' => $kind->value, Observation::NAME . ' = ?' => $name]
            );
        }
    }

    /**
     * Put the counter of names the inbox could not keep back as it was read before the test
     *
     * @return void
     */
    private function restoreFlag(): void
    {
        if (!$this->flagRead) {
            return;
        }
        if ($this->flagBefore === null) {
            $this->flags()->deleteFlag(FlagUndeclarableNames::FLAG_CODE);

            return;
        }
        $this->flags()->saveFlag(FlagUndeclarableNames::FLAG_CODE, $this->flagBefore);
    }

    /**
     * The fields a refusal of the platform names: in its parameters, and in those of each error it carries
     *
     * The platform's message is the untranslated text with a `%fieldName` placeholder; the field itself is one of
     * the refusal's parameters.
     *
     * @param RestResponse $response
     * @return list<string>
     */
    private function fieldsNamedBy(RestResponse $response): array
    {
        $refusal = $response->getException()[0] ?? null;
        self::assertInstanceOf(WebapiException::class, $refusal);
        $parameters = [$refusal->getDetails()];
        foreach ($refusal->getErrors() ?? [] as $error) {
            $parameters[] = $error->getParameters();
        }

        $fields = [];
        foreach ($parameters as $each) {
            $field = $each['fieldName'] ?? null;
            if (is_string($field)) {
                $fields[] = $field;
            }
        }

        return $fields;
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

    /**
     * A report as the storefront's observer sends it
     *
     * @param list<string> $names
     * @param string $storage
     * @param string $path
     * @param string $initiator
     * @return array<string, mixed>
     */
    private function body(array $names, string $storage, string $path, string $initiator = ''): array
    {
        return ['names' => $names, 'storage' => $storage, 'path' => $path, 'initiator' => $initiator];
    }

    /**
     * A decision under the store's policy, its snapshot stored inside the test's transaction
     *
     * @return string
     */
    private function decisionBody(): string
    {
        $storeId = (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
        $snapshots = self::service(PolicySnapshotStoreInterface::class);
        $policy = $snapshots->policyFor($storeId, $snapshots->ensure($storeId));
        self::assertNotNull($policy);

        return json_encode(
            [
                'decision' => [
                    'consentId' => Records::newId(),
                    'replacesId' => null,
                    'method' => 'accept_all',
                    'codes' => $policy->getCodes(),
                    'revision' => $policy->getRevision(),
                    'decidedAt' => time() - 5,
                    'policyHash' => $policy->getHash(),
                ],
            ],
            JSON_THROW_ON_ERROR
        );
    }

    private function rows(): ObservationTableRows
    {
        return self::service(ObservationTableRows::class);
    }

    private function flags(): FlagManager
    {
        return self::service(FlagManager::class);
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
