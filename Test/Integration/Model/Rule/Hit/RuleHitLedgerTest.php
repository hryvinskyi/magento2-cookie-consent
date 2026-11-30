<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Cron\PruneRuleHits;
use Hryvinskyi\CookieConsent\Model\ResourceModel\RuleHitLedger;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitCountsInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPruner;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitRowsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit\Fixture\HitTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FixedClock;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The rule hit counters over the real tables: the counts add up in one statement each, go with their rule when it is
 * deleted, and the pruning removes what no reader looks at any more
 *
 * Every count lies in 2001, under a store id no store has. The isolating transaction takes back every row.
 */
#[AppArea('global')]
#[DbIsolation(true)]
class RuleHitLedgerTest extends TestCase
{
    /** 2001-05-15 12:00 UTC */
    private const NOW = 989928000;

    private const STORE = 9403;

    /**
     * @var HitTableRows
     */
    private HitTableRows $rows;

    /**
     * @var HitCountsInterface
     */
    private HitCountsInterface $counts;

    protected function setUp(): void
    {
        $this->rows = self::service(HitTableRows::class);
        $this->counts = self::service(HitCountsInterface::class);
    }

    public function testTheContainerAnswersEveryPortWithTheLedger(): void
    {
        self::assertInstanceOf(RuleHitLedger::class, $this->counts);
        self::assertInstanceOf(RuleHitLedger::class, self::service(HitRowsInterface::class));
    }

    public function testHitsAddUpPerDayStoreAndRuleAndAnUnknownIdIsDropped(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hit-ledger.test.example');

        $this->counts->addHits('2001-05-14', self::STORE, [$ruleId, $ruleId + 100000], 10);
        $this->counts->addHits('2001-05-14', self::STORE, [$ruleId], 5);
        $this->counts->addHits('2001-05-15', self::STORE, [$ruleId], 1);

        self::assertSame(
            ['2001-05-14 ' . self::STORE => 15, '2001-05-15 ' . self::STORE => 1],
            $this->rows->hits($ruleId)
        );
        self::assertSame([], $this->rows->hits($ruleId + 100000));
        $totals = self::service(HitRowsInterface::class)->hits('2001-05-15', '2001-04-16');
        self::assertSame(['period' => 1, 'stale' => 16], $totals[$ruleId] ?? null);
    }

    public function testReportsAddUpPerDayAndStore(): void
    {
        $this->counts->addReport('2001-05-14', self::STORE, 10);
        $this->counts->addReport('2001-05-14', self::STORE, 10);

        self::assertSame(20, $this->rows->reports('2001-05-14', self::STORE));
    }

    public function testAPathAlreadyKeptIsNeitherAddedAgainNorCountedElsewhereAndAnEmptyPathIsNoPage(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hit-ledger.test.example');
        $address = 'https://cdn.rule-hit-ledger.test.example/x.js';

        foreach (['', '/a', '/a', '', '/b'] as $path) {
            $this->counts->addSeen($ruleId, $address, $path, '2001-05-14', 1, 5, 3);
        }

        self::assertSame(
            [$address => [
                'paths' => "/a\n/b",
                'more_paths' => 0,
                'sightings' => 5,
                'last_seen_on' => '2001-05-14',
            ]],
            $this->rows->seen($ruleId)
        );
    }

    public function testDeletingARuleTakesItsCountsWithIt(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hit-ledger.test.example');
        $this->counts->addHits('2001-05-14', self::STORE, [$ruleId], 10);
        $address = 'https://cdn.rule-hit-ledger.test.example/x.js';
        $this->counts->addSeen($ruleId, $address, '/', '2001-05-14', 10, 5, 3);

        self::service(BlockingRuleRepositoryInterface::class)->deleteById($ruleId);

        self::assertSame([], $this->rows->hits($ruleId));
        self::assertSame([], $this->rows->seen($ruleId));
    }

    public function testThePruningRemovesHitAndReportDaysPast90DaysAndAddressesUnseenFor30(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-hit-ledger.test.example');
        $this->counts->addHits('2001-02-13', self::STORE, [$ruleId], 1);
        $this->counts->addHits('2001-02-14', self::STORE, [$ruleId], 2);
        $this->counts->addReport('2001-02-13', self::STORE, 3);
        $this->counts->addReport('2001-02-14', self::STORE, 4);
        $this->rows->insertSeen($ruleId, 'https://cdn.rule-hit-ledger.test.example/old.js', '2001-04-14');
        $this->rows->insertSeen($ruleId, 'https://cdn.rule-hit-ledger.test.example/kept.js', '2001-04-15');

        $pruner = Bootstrap::getObjectManager()->create(HitPruner::class, ['clock' => new FixedClock(self::NOW)]);
        self::assertInstanceOf(HitPruner::class, $pruner);
        $pruner->prune();

        self::assertSame(['2001-02-14 ' . self::STORE => 2], $this->rows->hits($ruleId));
        self::assertNull($this->rows->reports('2001-02-13', self::STORE));
        self::assertSame(4, $this->rows->reports('2001-02-14', self::STORE));
        self::assertSame(
            ['https://cdn.rule-hit-ledger.test.example/kept.js'],
            array_keys($this->rows->seen($ruleId))
        );
    }

    public function testTheCronJobIsBuiltByTheContainerAndRuns(): void
    {
        $this->counts->addReport('1999-01-01', self::STORE, 1);

        self::service(PruneRuleHits::class)->execute();

        self::assertNull($this->rows->reports('1999-01-01', self::STORE));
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
