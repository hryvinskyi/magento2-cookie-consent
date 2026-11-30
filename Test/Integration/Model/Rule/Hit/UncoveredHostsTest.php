<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Api\UncoveredHostsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationFlags;
use Hryvinskyi\CookieConsent\Model\Observation\SharePeriods;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Suggestion as SuggestionResource;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\UncoveredHosts;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit\Fixture\HitTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FixedClock;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The flagged hosts no active script rule covers, through the real container over the real tables and the store
 * views' rule sets, each named after the catalogue's stored suggestion for one of its names
 *
 * The clock stands in May 2001 and every sighting lies in that month, under hosts no script has; the hosts read back
 * are narrowed to the test's own. The isolating transaction takes back every row; the policy change the stored rule
 * announces is flushed, so the store views' rule sets are built again.
 */
#[AppArea('global')]
#[DbIsolation(true)]
class UncoveredHostsTest extends TestCase
{
    /** 2001-05-15 12:00 UTC */
    private const NOW = 989928000;

    private const STORE = 9402;
    private const COVERED = 'cdn.uncovered-hosts-covered.example';
    private const UNCOVERED = 'ct.uncovered-hosts-open.example';

    public function testTheContainerAnswersTheUncoveredHostsWithTheModulesOwn(): void
    {
        self::assertInstanceOf(UncoveredHosts::class, self::service(UncoveredHostsInterface::class));
    }

    public function testAHostAnActiveScriptRuleCoversIsLeftOutAndTheOtherIsNamedAfterTheCatalogue(): void
    {
        self::service(HitTableRows::class)->storeRule(RuleTarget::ScriptSrc, 'uncovered-hosts-covered.example/tag/');
        self::service(HitTableRows::class)->storeRule(RuleTarget::ScriptSrc, self::UNCOVERED . '/x.js', false);
        $this->flagged(self::COVERED, 'unc_covered');
        $this->flagged(self::UNCOVERED, 'unc_open_first');
        $suggested = $this->flagged(self::UNCOVERED, 'unc_open_second');
        $this->flagged('', 'unc_own_page');
        $this->suggest($suggested, 'Example Pixel', 'marketing');
        $this->forgetRuleSets();

        $hosts = $this->ours($this->uncovered()->list(7));

        self::assertSame([self::UNCOVERED], array_map(
            static fn (UncoveredHostInterface $host): string => $host->getHost(),
            $hosts
        ), 'An inactive rule covers nothing; the shop\'s own pages are never listed.');
        self::assertSame('Example Pixel', $hosts[0]->getSuggestedName());
        self::assertSame('marketing', $hosts[0]->getSuggestedCategory());
        self::assertContains(ObservationTableRows::PREFIX . 'unc_open_first', $hosts[0]->getNames());
    }

    public function testAHostWithoutASuggestionIsNamedAfterItself(): void
    {
        $this->flagged(self::UNCOVERED, 'unc_plain');
        $this->forgetRuleSets();

        $hosts = $this->ours($this->uncovered()->list(7));

        self::assertSame(self::UNCOVERED, $hosts[0]->getSuggestedName());
        self::assertNull($hosts[0]->getSuggestedCategory());
    }

    /**
     * Store a waiting name a host set before a choice, reported in the period
     *
     * @param string $host
     * @param string $name without the prefix
     * @return int the observation's id
     */
    private function flagged(string $host, string $name): int
    {
        $id = self::service(ObservationTableRows::class)->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . $name,
            ['initiator' => $host, 'status' => 'waiting']
        );
        self::service(SightingTableRows::class)->insertDay($id, '2001-05-12', self::STORE, 'before', 20);

        return $id;
    }

    /**
     * Store the catalogue's suggestion for an observation
     *
     * @param int $observationId
     * @param string $provider
     * @param string $category
     * @return void
     */
    private function suggest(int $observationId, string $provider, string $category): void
    {
        $resource = self::service(ResourceConnection::class);
        $resource->getConnection()->insert($resource->getTableName(SuggestionResource::TABLE), [
            SuggestionResource::OBSERVATION_ID => $observationId,
            SuggestionResource::ADVISOR => TrackerInterface::ORIGIN_CATALOG,
            SuggestionResource::ATTEMPTS => 1,
            SuggestionResource::HAS_SUGGESTION => 1,
            SuggestionResource::CATEGORY_CODE => $category,
            SuggestionResource::PROVIDER => $provider,
        ]);
    }

    /**
     * Announce a change for every store and flush it, so the rule sets are built again
     *
     * @return void
     */
    private function forgetRuleSets(): void
    {
        $change = self::service(PolicyChangeInterface::class);
        $change->announce();
        $change->flush();
    }

    /**
     * The hosts the test flagged
     *
     * @param list<UncoveredHostInterface> $hosts
     * @return list<UncoveredHostInterface>
     */
    private function ours(array $hosts): array
    {
        return array_values(array_filter(
            $hosts,
            static fn (UncoveredHostInterface $host): bool => in_array(
                $host->getHost(),
                [self::COVERED, self::UNCOVERED],
                true
            ) || in_array(ObservationTableRows::PREFIX . 'unc_own_page', $host->getNames(), true)
        ));
    }

    /**
     * The uncovered hosts on the test's clock, built by the container over fresh rule sets
     *
     * @return UncoveredHostsInterface
     */
    private function uncovered(): UncoveredHostsInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        $flags = $objectManager->create(ObservationFlags::class, [
            'periods' => $objectManager->create(SharePeriods::class, ['clock' => new FixedClock(self::NOW)]),
        ]);
        $uncovered = $objectManager->create(UncoveredHosts::class, [
            'flags' => $flags,
            'ruleSets' => $objectManager->create(StoreRuleSetInterface::class),
        ]);
        self::assertInstanceOf(UncoveredHostsInterface::class, $uncovered);

        return $uncovered;
    }

    /**
     * A service the container builds
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private static function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
