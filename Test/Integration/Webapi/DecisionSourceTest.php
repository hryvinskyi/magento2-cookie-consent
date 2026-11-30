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
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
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
 * Where a decision was made, end to end through the decisions endpoint: a body with a source and a page is stored
 * with them; one without them, as an older script sends it, is recorded with an unknown source and no page; a page
 * that is more than a path and a source the server does not know are kept as empty and unknown, never refused
 *
 * Each test runs in a fresh application, as the endpoint's own test does, for the same reason: the REST response
 * the platform shares keeps every error it was given. The snapshot is stored inside the test's transaction and
 * rolled back with the records; the throttle counters are removed afterwards.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class DecisionSourceTest extends TestCase
{
    private const STORE = 'default';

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
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testASourceAndAPageAreStoredWithTheRecord(): void
    {
        $id = Records::newId();

        $response = $this->client->post(
            self::STORE,
            $this->body($this->snapshot(), $id, ['source' => 'preferences', 'page' => '/women/tops.html'])
        );

        self::assertSame(200, $this->client->statusOf($response), (string) $response->getBody());
        self::assertSame(['preferences', '/women/tops.html'], $this->placeOf($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testABodyWithoutThemIsRecordedWithAnUnknownSourceAndNoPage(): void
    {
        $id = Records::newId();

        $response = $this->client->post(self::STORE, $this->body($this->snapshot(), $id));

        self::assertSame(200, $this->client->statusOf($response), (string) $response->getBody());
        self::assertSame(['unknown', ''], $this->placeOf($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    public function testAQueryStringAndAnUnknownSourceAreDroppedNotRefused(): void
    {
        $id = Records::newId();

        $response = $this->client->post(
            self::STORE,
            $this->body($this->snapshot(), $id, ['source' => 'footer', 'page' => '/checkout?email=jane@example.com'])
        );

        self::assertSame(200, $this->client->statusOf($response), (string) $response->getBody());
        self::assertSame(['unknown', ''], $this->placeOf($id));
    }

    /**
     * The stored row's source and page, as text
     *
     * @param string $consentId
     * @return array{string|null, string|null}
     */
    private function placeOf(string $consentId): array
    {
        $row = self::service(RecordTableRows::class)->row($consentId) ?? [];
        $source = $row['source'] ?? null;
        $page = $row['page'] ?? null;

        return [is_string($source) ? $source : null, is_string($page) ? $page : null];
    }

    private function snapshot(): PolicyInterface
    {
        $storeId = (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
        $snapshots = self::service(PolicySnapshotStoreInterface::class);
        $policy = $snapshots->policyFor($storeId, $snapshots->ensure($storeId));
        self::assertNotNull($policy);

        return $policy;
    }

    /**
     * The JSON body of an "accept all" decision under the policy, made a few seconds ago, with the fields given
     *
     * @param PolicyInterface $policy
     * @param string $id
     * @param array<string, string> $place the source and the page, when sent
     * @return string
     */
    private function body(PolicyInterface $policy, string $id, array $place = []): string
    {
        return json_encode(['decision' => [
            'consentId' => $id,
            'replacesId' => null,
            'method' => 'accept_all',
            'codes' => $policy->getCodes(),
            'revision' => $policy->getRevision(),
            'decidedAt' => time() - 5,
            'policyHash' => $policy->getHash(),
        ] + $place], JSON_THROW_ON_ERROR);
    }

    /**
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
