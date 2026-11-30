<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettings;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieIssuer;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributesInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\DecisionsEndpointClient;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\RecordedDecisions;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\RecordingCookieManager;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\Webapi\Rest\Response as RestResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The decisions endpoint end to end: an anonymous POST goes through the platform's REST front controller — its
 * router, the input processor that hydrates the decision, the error processor — to the recorder, the record table
 * and the cookie manager
 *
 * Each test runs in a fresh application, because the REST response the platform shares keeps every error it was
 * given; a refused request is therefore the last one of its test. The snapshot a test needs is stored inside the
 * test's transaction and rolled back with the records; the observer and the recording cookie manager live only in
 * the test's application; the throttle counters the requests made are removed afterwards, the request's server
 * values and the consent cookie put back. The module is switched on, and the limits set, by configuration
 * fixtures that the framework takes back.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class DecisionsEndpointTest extends TestCase
{
    private const STORE = 'default';
    private const SECOND_STORE = 'fixture_second_store';

    /**
     * @var DecisionsEndpointClient
     */
    private DecisionsEndpointClient $client;
    /**
     * @var RecordingCookieManager
     */
    private RecordingCookieManager $cookies;

    protected function setUp(): void
    {
        $this->client = new DecisionsEndpointClient();
        $cookies = Bootstrap::getObjectManager()->create(RecordingCookieManager::class);
        self::assertInstanceOf(RecordingCookieManager::class, $cookies);
        $this->cookies = $cookies;
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);
        $objectManager->addSharedInstance(
            $objectManager->create(ConsentCookieIssuer::class, ['cookies' => $this->cookies]),
            ConsentCookieIssuer::class
        );
    }

    protected function tearDown(): void
    {
        $this->client->forget();
        unset($_COOKIE[VisitorConsentInterface::COOKIE_NAME]);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAValidDecisionIsRecordedForTheStoreOfTheAddressAndAnsweredWithItsReceipt(): void
    {
        $observer = RecordedDecisions::listen();
        $policy = $this->snapshot(self::STORE);
        $id = Records::newId();
        $userAgent = str_repeat('Agent ', 50);

        $before = time();
        $response = $this->client->post(
            self::STORE,
            $this->body($policy, $id),
            DecisionsEndpointClient::ADDRESS,
            $userAgent
        );

        self::assertSame(200, $this->client->statusOf($response), $response->getBody());
        $receipt = $this->json($response);
        self::assertSame($id, $receipt['consent_id'] ?? null);
        self::assertIsInt($receipt['recorded_at'] ?? null);
        self::assertGreaterThanOrEqual($before, $receipt['recorded_at']);
        self::assertSame(1, $this->rows()->count($id));
        $row = $this->rows()->row($id);
        self::assertNotNull($row);
        self::assertIsNumeric($row['store_id']);
        self::assertSame($this->storeId(self::STORE), (int) $row['store_id']);
        self::assertSame('203.0.113.0', $row['ip'], 'The address is kept anonymised.');
        self::assertSame(substr($userAgent, 0, 255), $row['user_agent'], 'The user agent is cut to 255 bytes.');
        self::assertSame(implode('-', $policy->getCodes()), $row['granted_codes']);
        self::assertCount(1, $observer->records);
        self::assertSame($id, $observer->records[0]->getConsentId());
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testTheSameBodyAgainGetsTheSameReceiptStaysOneRowAndIsAnnouncedOnce(): void
    {
        $observer = RecordedDecisions::listen();
        $body = $this->body($this->snapshot(self::STORE), $id = Records::newId());

        $first = $this->json($this->client->post(self::STORE, $body));
        $second = $this->client->post(self::STORE, $body);

        self::assertSame(200, $this->client->statusOf($second), $second->getBody());
        self::assertSame($first, $this->json($second), 'The same receipt, with the first call\'s time.');
        self::assertSame(1, $this->rows()->count($id));
        self::assertCount(1, $observer->records, 'The observer hears of the record exactly once.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testTheSameIdWithOtherCodesIsAConflictAndTheRowIsUnchanged(): void
    {
        $observer = RecordedDecisions::listen();
        $policy = $this->snapshot(self::STORE);
        $id = Records::newId();
        $this->client->post(self::STORE, $this->body($policy, $id));
        $stored = $this->rows()->row($id);

        $response = $this->client->post(
            self::STORE,
            $this->body($policy, $id, 'reject_all', [$policy->getEssentialCode()])
        );

        self::assertSame(409, $this->client->statusOf($response));
        self::assertSame($stored, $this->rows()->row($id));
        self::assertCount(1, $observer->records);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testABodyWithoutAFieldIsABadRequest(): void
    {
        $decision = $this->decision($this->snapshot(self::STORE), $id = Records::newId());
        unset($decision['policyHash']);

        $response = $this->client->post(self::STORE, $this->encode(['decision' => $decision]));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertStringContainsString('policyHash', $this->client->messageOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAFieldOfTheWrongTypeIsABadRequestNotAServerError(): void
    {
        $decision = $this->decision($this->snapshot(self::STORE), $id = Records::newId());
        $decision['revision'] = 'seven';

        $response = $this->client->post(self::STORE, $this->encode(['decision' => $decision]));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testCodesThatAreNotAListOfTextIsABadRequestNotAServerError(): void
    {
        $decision = $this->decision($this->snapshot(self::STORE), $id = Records::newId());
        $decision['codes'] = 'necessary';

        $response = $this->client->post(self::STORE, $this->encode(['decision' => $decision]));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    /**
     * A list inside the codes is turned into text by the platform's input processor before the recorder runs
     *
     * The processor converts each item of a list of text with `settype()`; an item that is itself a list raises
     * PHP's "Array to string conversion" warning, which the installed error handler throws as an exception that
     * the input processor does not catch. The web API answers it as an unexpected error. Nothing reaches the
     * recorder, so nothing is counted, written or set.
     */
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testANestedListInsideTheCodesIsAServerErrorOfThePlatformAndNothingIsWritten(): void
    {
        $decision = $this->decision($this->snapshot(self::STORE), $id = Records::newId());
        $decision['codes'] = [['necessary']];

        $response = $this->client->post(self::STORE, $this->encode(['decision' => $decision]));

        self::assertSame(500, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
        self::assertSame([], $this->cookies->sent);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAnUnknownMethodIsABadRequestThatNamesTheField(): void
    {
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(self::STORE), $id, 'accept_most'));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertStringContainsString('"method"', $this->client->messageOf($response));
        self::assertStringNotContainsString('accept_most', $this->client->messageOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAnExtraUnknownKeyIsABadRequestOfThePlatformNotAServerError(): void
    {
        $decision = $this->decision($this->snapshot(self::STORE), $id = Records::newId());
        $decision['visitorEmail'] = 'someone@example.test';

        $response = $this->client->post(self::STORE, $this->encode(['decision' => $decision]));

        self::assertSame(400, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAHashTheStoreHoldsNoSnapshotForIsRetryLaterWithARetryAfterHeader(): void
    {
        $policy = $this->snapshot(self::STORE);
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($policy, $id, hash: str_repeat('e', 64)));

        self::assertSame(503, $this->client->statusOf($response));
        $retryAfter = $response->getHeader('Retry-After');
        self::assertInstanceOf(HeaderInterface::class, $retryAfter);
        // The header line as it is sent; the parsed header object types its value as a number of seconds
        self::assertSame('Retry-After: 300', $retryAfter->toString());
        self::assertSame(0, $this->rows()->count($id));
    }

    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ConsentSettings::XML_PATH_LIFETIME_DAYS, '30', ScopeInterface::SCOPE_STORE, self::SECOND_STORE)]
    public function testAHashOfAnotherStoresSnapshotIsRetryLater(): void
    {
        $other = $this->snapshot(self::SECOND_STORE);
        self::assertNull(
            $this->snapshots()->find($this->storeId(self::STORE), $other->getHash()),
            'The second store\'s lifetime gives its policy a hash of its own.'
        );
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($other, $id));

        self::assertSame(503, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(RecordSettings::XML_PATH_CLIENT_LIMIT, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testACallerOverItsLimitIsTooManyRequests(): void
    {
        $policy = $this->snapshot(self::STORE);
        $first = $this->client->post(self::STORE, $this->body($policy, Records::newId()));
        self::assertSame(200, $this->client->statusOf($first), $first->getBody());
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($policy, $id));

        self::assertSame(429, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(RecordSettings::XML_PATH_STORE_LIMIT, '2', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAStoreOverItsLimitFromSeveralCallersIsTooManyRequests(): void
    {
        $policy = $this->snapshot(self::STORE);
        foreach (['203.0.113.77', '198.51.100.20'] as $address) {
            $response = $this->client->post(self::STORE, $this->body($policy, Records::newId()), $address);
            self::assertSame(200, $this->client->statusOf($response), $response->getBody());
        }
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($policy, $id), '192.0.2.33');

        self::assertSame(429, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithTheMatchingConsentCookieTheResponseSetsItAgainUntilTheAbsoluteExpiry(): void
    {
        $policy = $this->snapshot(self::STORE);
        $id = Records::newId();
        $decidedAt = time() - 5;
        $state = $this->states()->decided(
            $id,
            $policy->getRevision(),
            $decidedAt,
            DecisionMethod::AcceptAll,
            $policy->getCodes()
        );
        $_COOKIE[VisitorConsentInterface::COOKIE_NAME] = $this->codec()->encode($state);

        $response = $this->client->post(self::STORE, $this->body($policy, $id, decidedAt: $decidedAt));

        self::assertSame(200, $this->client->statusOf($response), $response->getBody());
        self::assertCount(1, $this->cookies->sent);
        $sent = $this->cookies->sent[0];
        $attributes = $this->attributes()->forStore($this->storeId(self::STORE));
        self::assertSame(VisitorConsentInterface::COOKIE_NAME, $sent['name']);
        self::assertSame($this->codec()->encode($state), $sent['value']);
        self::assertSame($attributes->getPath(), $sent['metadata']['path'] ?? null);
        self::assertSame($attributes->getDomain(), $sent['metadata']['domain'] ?? null);
        self::assertSame($attributes->isSecure(), $sent['metadata']['secure'] ?? null);
        self::assertFalse($sent['metadata']['http_only'] ?? null);
        self::assertSame('Lax', $sent['metadata']['samesite'] ?? null);
        $duration = $sent['metadata']['duration'] ?? null;
        self::assertIsInt($duration);
        self::assertEqualsWithDelta(
            $decidedAt + $policy->getLifetime(),
            time() + $duration,
            2,
            'The cookie expires at the decided time plus the lifetime.'
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithoutTheConsentCookieTheResponseSetsNone(): void
    {
        $response = $this->client->post(self::STORE, $this->body($this->snapshot(self::STORE), Records::newId()));

        self::assertSame(200, $this->client->statusOf($response), $response->getBody());
        self::assertSame([], $this->cookies->sent);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testWithTheModuleOffForTheStoreTheEndpointIsNotFound(): void
    {
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(self::STORE), $id));

        self::assertSame(404, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    /**
     * Store the store's snapshot inside the test's transaction and return the policy it holds
     *
     * @param string $storeCode
     * @return PolicyInterface
     */
    private function snapshot(string $storeCode): PolicyInterface
    {
        $storeId = $this->storeId($storeCode);
        $hash = $this->snapshots()->ensure($storeId);
        $policy = $this->snapshots()->policyFor($storeId, $hash);
        self::assertNotNull($policy);

        return $policy;
    }

    /**
     * The JSON body of a decision under the policy
     *
     * @param PolicyInterface $policy
     * @param string $id
     * @param string $method
     * @param list<string>|null $codes the policy's codes when null
     * @param string|null $hash the policy's hash when null
     * @param int|null $decidedAt a few seconds ago when null
     * @return string
     */
    private function body(
        PolicyInterface $policy,
        string $id,
        string $method = 'accept_all',
        ?array $codes = null,
        ?string $hash = null,
        ?int $decidedAt = null
    ): string {
        return $this->encode(['decision' => $this->decision($policy, $id, $method, $codes, $hash, $decidedAt)]);
    }

    /**
     * A decision under the policy, as the browser's receipt spells it
     *
     * @param PolicyInterface $policy
     * @param string $id
     * @param string $method
     * @param list<string>|null $codes
     * @param string|null $hash
     * @param int|null $decidedAt
     * @return array<string, mixed>
     */
    private function decision(
        PolicyInterface $policy,
        string $id,
        string $method = 'accept_all',
        ?array $codes = null,
        ?string $hash = null,
        ?int $decidedAt = null
    ): array {
        return [
            'consentId' => $id,
            'replacesId' => null,
            'method' => $method,
            'codes' => $codes ?? $policy->getCodes(),
            'revision' => $policy->getRevision(),
            'decidedAt' => $decidedAt ?? time() - 5,
            'policyHash' => $hash ?? $policy->getHash(),
        ];
    }

    /**
     * @param array<string, mixed> $body
     * @return string
     */
    private function encode(array $body): string
    {
        return json_encode($body, JSON_THROW_ON_ERROR);
    }

    /**
     * @param RestResponse $response
     * @return array<mixed>
     */
    private function json(RestResponse $response): array
    {
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    private function storeId(string $storeCode): int
    {
        return (int) self::service(StoreManagerInterface::class)->getStore($storeCode)->getId();
    }

    private function snapshots(): PolicySnapshotStoreInterface
    {
        return self::service(PolicySnapshotStoreInterface::class);
    }

    private function rows(): RecordTableRows
    {
        return self::service(RecordTableRows::class);
    }

    private function states(): ConsentStateFactoryInterface
    {
        return self::service(ConsentStateFactoryInterface::class);
    }

    private function codec(): ConsentCookieCodecInterface
    {
        return self::service(ConsentCookieCodecInterface::class);
    }

    private function attributes(): CookieAttributesInterface
    {
        return self::service(CookieAttributesInterface::class);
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
