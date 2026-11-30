<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\RuleHitSettings;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecorder;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit\Fixture\HitTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture\RuleHitsEndpointClient;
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
 * The rule hits endpoint end to end: an anonymous POST goes through the platform's REST front controller — its
 * router, the input processor, the error processor — to the service, the throttle and the hit counters
 *
 * Each test runs in a fresh application, because the REST response the platform shares keeps every error it was
 * given; a refused request is therefore the last one of its test. The rules and the counts are written inside the
 * test's isolating transaction, which takes them back; the throttle counters the requests made are removed and the
 * request's server values put back after every test. The module, the sample and the limits are set by configuration
 * fixtures the framework takes back. Addresses use hosts no script has.
 */
#[AppArea('webapi_rest')]
#[AppIsolation(true)]
#[DbIsolation(true)]
class RuleHitsEndpointTest extends TestCase
{
    private const STORE = 'default';
    private const ADDRESS = 'https://cdn.rule-hits.test.example/tag.js';

    /**
     * @var RuleHitsEndpointClient
     */
    private RuleHitsEndpointClient $client;

    /**
     * @var HitTableRows
     */
    private HitTableRows $rows;

    protected function setUp(): void
    {
        $this->client = new RuleHitsEndpointClient();
        $this->rows = self::service(HitTableRows::class);
    }

    protected function tearDown(): void
    {
        $this->client->forget();
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0.1')]
    public function testAReportCountsTheHitTheAddressWithItsPageAndTheSessionByTheWeight(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');
        $today = gmdate('Y-m-d');
        $before = $this->rows->reports($today, $this->storeId()) ?? 0;

        $response = $this->client->post(self::STORE, [
            'hits' => [$ruleId . ' ' . self::ADDRESS . '?uid=visitor@example.org#top', $ruleId . ' '],
            'path' => '/journal/waxing',
            'first' => true,
        ]);

        $this->assertAccepted($response);
        self::assertSame([$today . ' ' . $this->storeId() => 10], $this->rows->hits($ruleId), 'One hit per rule.');
        self::assertSame(
            [self::ADDRESS => [
                'paths' => '/journal/waxing',
                'more_paths' => 0,
                'sightings' => 10,
                'last_seen_on' => $today,
            ]],
            $this->rows->seen($ruleId),
            'The address is kept without its query string and fragment, with its page.'
        );
        self::assertSame($before + 10, $this->rows->reports($today, $this->storeId()));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '1')]
    public function testAnIdThatNamesNoStoredRuleIsDroppedAndTheReportStillAccepted(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');
        self::service(BlockingRuleRepositoryInterface::class)->deleteById($ruleId);

        $response = $this->client->post(self::STORE, ['hits' => [$ruleId . ' ' . self::ADDRESS], 'path' => '/']);

        $this->assertAccepted($response);
        self::assertSame([], $this->rows->hits($ruleId));
        self::assertSame([], $this->rows->seen($ruleId));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '1')]
    #[Config(RuleHitSettings::XML_PATH_CLIENT_LIMIT, '0')]
    public function testAnAddressKeepsThreePagesAndCountsTheRestAndARuleKeepsFiveAddresses(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');
        foreach (['/a', '/b', '/a', '/c', '/d', '/e'] as $path) {
            $this->assertAccepted($this->client->post(self::STORE, [
                'hits' => [$ruleId . ' ' . self::ADDRESS],
                'path' => $path,
            ]));
        }
        $addresses = [];
        for ($i = 1; $i <= 6; $i++) {
            $addresses[] = $ruleId . ' https://cdn.rule-hits.test.example/' . $i . '.js';
        }
        $this->assertAccepted($this->client->post(self::STORE, ['hits' => $addresses, 'path' => '/f']));

        $seen = $this->rows->seen($ruleId);
        $kept = $seen[self::ADDRESS] ?? null;
        self::assertNotNull($kept);
        self::assertSame("/a\n/b\n/c", $kept['paths'], 'The first three distinct pages.');
        self::assertSame(2, $kept['more_paths'], 'Each report from another page.');
        self::assertSame(6, $kept['sightings']);
        self::assertCount(5, $seen, 'A new address is dropped while the rule keeps five.');
        self::assertArrayNotHasKey('https://cdn.rule-hits.test.example/5.js', $seen);
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '1')]
    public function testMalformedHitsAreABadRequestThatEchoesNothingAndCountsNothing(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');

        $response = $this->client->post(self::STORE, [
            'hits' => [$ruleId . ' ' . self::ADDRESS, $ruleId . '  curious-bot.example'],
            'path' => '/',
        ]);

        self::assertSame(400, $this->client->statusOf($response));
        self::assertStringNotContainsString('curious-bot', $this->client->messageOf($response));
        self::assertSame([], $this->rows->hits($ruleId));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '1')]
    #[Config(RuleHitSettings::XML_PATH_CLIENT_LIMIT, '1')]
    public function testACallerOverItsLimitIsTooManyRequestsAndTheDecisionsBucketIsUntouched(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');
        $subject = $this->client->subjectOf();
        $this->assertAccepted($this->client->post(self::STORE, ['hits' => [$ruleId . ' '], 'path' => '/']));

        $response = $this->client->post(self::STORE, ['hits' => [$ruleId . ' '], 'path' => '/']);

        self::assertSame(429, $this->client->statusOf($response));
        self::assertSame(1, array_sum($this->rows->hits($ruleId)), 'The refused report counted nothing.');
        self::assertFalse(
            $this->client->isCounted(ConsentRecorder::CLIENT_BUCKET, $subject),
            'A hit report never counts against the room a decision needs.'
        );
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '1')]
    public function testWithTheModuleOffForTheStoreTheReportIsAcceptedAndNothingIsWritten(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');

        $this->assertAccepted($this->client->post(self::STORE, ['hits' => [$ruleId . ' '], 'path' => '/']));

        self::assertSame([], $this->rows->hits($ruleId));
    }

    #[Config(ConsentSettings::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, self::STORE)]
    #[Config(ObservationSettings::XML_PATH_SAMPLE, '0')]
    public function testWithNoSessionInTheSampleTheReportIsAcceptedAndNothingIsWritten(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hits.test.example');

        $this->assertAccepted($this->client->post(self::STORE, ['hits' => [$ruleId . ' '], 'path' => '/']));

        self::assertSame([], $this->rows->hits($ruleId));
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
