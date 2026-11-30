<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettings;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\RecordTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\DecisionsEndpointClient;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The decisions endpoint on a store where the banner is off: a decision that arrives with the test marker, with
 * test mode on, is recorded as a test record — the storefront check needs to find it — and one without the marker,
 * or with test mode off, is refused as on any store that does not manage consent; on a store where the banner is on,
 * a decision without the marker is an ordinary record
 *
 * Each test runs in a fresh application, as the endpoint's own test does, for the same reason: the REST response
 * the platform shares keeps every error it was given. The snapshot is stored inside the test's transaction and
 * rolled back with the records; the throttle counters and the marker cookie are removed afterwards.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class TestModeDecisionsTest extends TestCase
{
    private const STORE = 'default';
    private const MARKER = VisitorConsentInterface::COOKIE_NAME . '_test_mode';

    /**
     * @var DecisionsEndpointClient
     */
    private DecisionsEndpointClient $client;

    protected function setUp(): void
    {
        $this->client = new DecisionsEndpointClient();
    }

    protected function tearDown(): void
    {
        $this->client->forget();
        unset($_COOKIE[self::MARKER]);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testADecisionWithTheMarkerIsRecorded(): void
    {
        $_COOKIE[self::MARKER] = TestModeRequestInterface::MARKER_VALUE;
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(), $id));

        self::assertSame(200, $this->client->statusOf($response), (string) $response->getBody());
        self::assertSame(1, $this->rows()->count($id));
        self::assertSame('1', $this->testColumn($id), 'It is stored as a test record.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testADecisionWithoutTheMarkerOnAStoreWithTheBannerOnIsAnOrdinaryRecord(): void
    {
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(), $id));

        self::assertSame(200, $this->client->statusOf($response), (string) $response->getBody());
        self::assertSame('0', $this->testColumn($id), 'It is not a test record.');
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '1')]
    public function testADecisionWithoutTheMarkerIsRefused(): void
    {
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(), $id));

        self::assertSame(404, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(TestModeSettings::XML_PATH_TEST_MODE, '0')]
    public function testWithTestModeOffTheMarkerCountsForNothing(): void
    {
        $_COOKIE[self::MARKER] = TestModeRequestInterface::MARKER_VALUE;
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(), $id));

        self::assertSame(404, $this->client->statusOf($response));
        self::assertSame(0, $this->rows()->count($id));
    }

    /**
     * The store's snapshot, stored now, and the policy it holds
     *
     * @return PolicyInterface
     */
    private function snapshot(): PolicyInterface
    {
        $storeId = (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
        $snapshots = self::service(PolicySnapshotStoreInterface::class);
        $policy = $snapshots->policyFor($storeId, $snapshots->ensure($storeId));
        self::assertNotNull($policy);

        return $policy;
    }

    /**
     * The JSON body of an "accept all" decision under the policy, made a few seconds ago
     *
     * @param PolicyInterface $policy
     * @param string $id
     * @return string
     */
    private function body(PolicyInterface $policy, string $id): string
    {
        return json_encode(['decision' => [
            'consentId' => $id,
            'replacesId' => null,
            'method' => 'accept_all',
            'codes' => $policy->getCodes(),
            'revision' => $policy->getRevision(),
            'decidedAt' => time() - 5,
            'policyHash' => $policy->getHash(),
        ]], JSON_THROW_ON_ERROR);
    }

    /**
     * The stored row's test column as text; null when there is no row or no such column
     *
     * @param string $consentId
     * @return string|null
     */
    private function testColumn(string $consentId): ?string
    {
        $value = $this->rows()->row($consentId)['is_test'] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    private function rows(): RecordTableRows
    {
        return self::service(RecordTableRows::class);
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
