<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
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
 * How a browser's report through the platform's REST front controller is counted: a waiting name's day count under
 * the state the browser names, its page, and the session on its first report — each by the weight of the browser
 * sample — while a report of an older script counts under the unknown state and a name the inbox refuses counts
 * nothing
 *
 * Each test runs in a fresh application, without the isolating transaction (the inbox writes nothing while one is
 * open). Every name it sends carries the inbox fixture's prefix, so removing its observations removes their counts
 * with them; the session count of today and the store view is put back as it was read; the module's cache type is
 * switched on, emptied and put back; the throttle counters are removed. The module is switched on and the sample set
 * by configuration fixtures that the framework takes back.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(false)]
class ObservationSightingsEndpointTest extends TestCase
{
    private const STORE = 'default';
    private const PREFIX = ObservationTableRows::PREFIX . 'counted_';

    /**
     * @var ObservationsEndpointClient
     */
    private ObservationsEndpointClient $client;

    /**
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $cacheType = null;

    /**
     * @var string
     */
    private string $today = '';

    /**
     * @var int
     */
    private int $storeId = 0;

    /**
     * Whether the session count was read before the test, so that only a count that was read is put back
     *
     * @var bool
     */
    private bool $reportsRead = false;

    /**
     * @var int|null
     */
    private ?int $reportsBefore = null;

    protected function setUp(): void
    {
        $this->client = new ObservationsEndpointClient();
        $this->today = gmdate('Y-m-d');
        $this->storeId = (int) self::service(StoreManagerInterface::class)->getStore(self::STORE)->getId();
        $this->reportsBefore = $this->sightings()->reports($this->today, $this->storeId);
        $this->reportsRead = true;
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
        $failure = null;
        foreach ([
            fn () => $this->client->forget(),
            fn () => $this->rows()->removeTestRows(),
            fn () => $this->reportsRead
                ? $this->sightings()->putReports($this->today, $this->storeId, $this->reportsBefore)
                : null,
            fn () => $this->cacheType?->restore(),
        ] as $step) {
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

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.25')]
    public function testAFirstReportWithAStateCountsTheNameThePageAndTheSessionByTheSamplesWeight(): void
    {
        $name = self::PREFIX . 'first';

        $response = $this->client->post(self::STORE, $this->body([$name], '/bags.html', 'before', true));

        $this->assertAccepted($response);
        $id = $this->idOf($name);
        self::assertSame([$this->today . '|' . $this->storeId . '|before' => 4], $this->sightings()->days($id));
        self::assertSame(['/bags.html' => [4, $this->today]], $this->sightings()->pages($id));
        self::assertSame(
            ($this->reportsBefore ?? 0) + 4,
            $this->sightings()->reports($this->today, $this->storeId)
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.1')]
    public function testAReportOfAnOlderScriptCountsItsNameUnderTheUnknownStateAndNoSession(): void
    {
        $name = self::PREFIX . 'older';

        $response = $this->client->post(
            self::STORE,
            ['names' => [$name], 'storage' => 'cookie', 'path' => '/', 'initiator' => '']
        );

        $this->assertAccepted($response);
        self::assertSame(
            [$this->today . '|' . $this->storeId . '|' => 10],
            $this->sightings()->days($this->idOf($name))
        );
        self::assertSame($this->reportsBefore, $this->sightings()->reports($this->today, $this->storeId));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.1')]
    public function testAStateTheServerDoesNotKnowCountsAsUnknownAndAPathWithAQueryCountsNoPage(): void
    {
        $name = self::PREFIX . 'junk';

        $this->assertAccepted(
            $this->client->post(self::STORE, $this->body([$name], '/checkout?token=secret', 'granted', false))
        );

        $id = $this->idOf($name);
        self::assertSame([$this->today . '|' . $this->storeId . '|' => 10], $this->sightings()->days($id));
        self::assertSame([], $this->sightings()->pages($id));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.1')]
    public function testADeclaredNameAndANameTheInboxCannotKeepCountNothingWhileTheSessionCounts(): void
    {
        $declared = self::PREFIX . 'declared';
        $id = $this->rows()->insert(StorageKind::Cookie, $declared, ['status' => 'declared']);

        $response = $this->client->post(
            self::STORE,
            $this->body([$declared, self::PREFIX . 'wild*card'], '/', 'refused', true)
        );

        $this->assertAccepted($response);
        self::assertSame([], $this->sightings()->days($id));
        self::assertSame([], $this->sightings()->pages($id));
        self::assertNull($this->rows()->row(StorageKind::Cookie, self::PREFIX . 'wild*card'));
        self::assertSame(
            ($this->reportsBefore ?? 0) + 10,
            $this->sightings()->reports($this->today, $this->storeId)
        );
    }

    /**
     * A report as the storefront's observer sends it, with the consent state and the session's first flag
     *
     * @param list<string> $names
     * @param string $path
     * @param string $state
     * @param bool $first
     * @return array<string, mixed>
     */
    private function body(array $names, string $path, string $state, bool $first): array
    {
        return [
            'names' => $names,
            'storage' => 'cookie',
            'path' => $path,
            'initiator' => '',
            'state' => $state,
            'first' => $first,
        ];
    }

    private function assertAccepted(RestResponse $response): void
    {
        self::assertFalse($response->isException(), 'The report is not refused.');
        self::assertSame(200, $response->getHttpResponseCode(), (string) $response->getBody());
        self::assertTrue(json_decode((string) $response->getBody(), true, 4, JSON_THROW_ON_ERROR));
    }

    /**
     * The id of the cookie the inbox stored under the name
     *
     * @param string $name
     * @return int
     */
    private function idOf(string $name): int
    {
        $id = $this->rows()->row(StorageKind::Cookie, $name)['observation_id'] ?? null;
        self::assertIsNumeric($id, 'The inbox holds the name.');

        return (int) $id;
    }

    private function rows(): ObservationTableRows
    {
        return self::service(ObservationTableRows::class);
    }

    private function sightings(): SightingTableRows
    {
        return self::service(SightingTableRows::class);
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
