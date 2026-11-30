<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationFlags;
use Hryvinskyi\CookieConsent\Model\Observation\SharePeriods;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitCountsInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPeriods;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\ReplacementHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RuleActivity;
use Hryvinskyi\CookieConsent\Model\Visit\VisitLedgerInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\SightingTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit\Fixture\HitTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\FixedClock;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The activity of stored rules through the real container over the real tables: hits as a share of the reporting
 * sessions or of the visits, the recent addresses, a stale rule and the host that probably replaced it
 *
 * The clock stands in May 2001 and every count lies in that spring, under a store id no store has and hosts no script
 * has. The isolating transaction takes back every rule, count, observation and the counting milestone; the
 * configuration fixture takes back the setting.
 */
#[AppArea('global')]
#[DbIsolation(true)]
class RuleActivityTest extends TestCase
{
    /** 2001-05-15 12:00 UTC */
    private const NOW = 989928000;

    /** 2001-04-01 00:00 UTC */
    private const COUNTING_SINCE = 986083200;

    /** 2001-01-01 00:00 UTC */
    private const LONG_AGO = 978307200;

    private const STORE = 9401;
    private const ADDRESS = 'https://cdn.rule-activity.test.example/tag.js';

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

    public function testTheContainerAnswersTheActivityWithTheModulesOwn(): void
    {
        self::assertInstanceOf(RuleActivity::class, self::service(RuleActivityInterface::class));
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
    public function testWithoutVisitsCountedTheHitsAreAShareOfTheReportingSessions(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-activity.test.example');
        $this->counts->addHits('2001-05-14', self::STORE, [$ruleId], 30);
        $this->counts->addHits('2001-05-01', self::STORE, [$ruleId], 500);
        $this->counts->addReport('2001-05-13', self::STORE, 120);
        $this->counts->addSeen($ruleId, self::ADDRESS, '/journal/waxing', '2001-05-14', 30, 5, 3);
        $this->rows->insertSeen($ruleId, 'https://cdn.rule-activity.test.example/old.js', '2001-05-02');

        $activity = $this->activity()->forRules(7)[$ruleId] ?? null;

        self::assertNotNull($activity);
        self::assertSame(30, $activity->getHeldBack(), 'Only the hits of the period.');
        self::assertSame([0.25, ShareBasis::Reports], [$activity->getShare(), $activity->getShareBasis()]);
        self::assertCount(1, $activity->getRecent(), 'Only an address seen in the period.');
        self::assertSame(self::ADDRESS, $activity->getRecent()[0]->getAddress());
        self::assertSame(['/journal/waxing'], $activity->getRecent()[0]->getPaths());
        self::assertFalse($activity->isStale());
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '1')]
    public function testWhileVisitsWereCountedTheWholePeriodTheHitsAreAShareOfTheVisits(): void
    {
        self::service(MilestonesInterface::class)->record(VisitSettingsInterface::COUNTING_SINCE, self::COUNTING_SINCE);
        self::service(VisitLedgerInterface::class)->add('2001-05-10', self::STORE, VisitKind::Asked, 600);
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-activity.test.example');
        $this->counts->addHits('2001-05-14', self::STORE, [$ruleId], 30);
        $this->counts->addReport('2001-05-13', self::STORE, 40);

        $activity = $this->activity()->forRules(7)[$ruleId] ?? null;

        self::assertNotNull($activity);
        self::assertSame([0.05, ShareBasis::Visits], [$activity->getShare(), $activity->getShareBasis()]);
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
    public function testAnOldRuleWithoutHitsWhileReportsArrivedIsStaleAndPointsAtTheFlaggedHostOfTheSameOwner(): void
    {
        $stale = $this->rows->storeRule(RuleTarget::ScriptSrc, 'static.rule-activity-owner.example/c/old.js');
        $matching = $this->rows->storeRule(RuleTarget::ScriptSrc, 'cdn.rule-activity-owner.example/live.js');
        $recent = $this->rows->storeRule(RuleTarget::ScriptSrc, 'new.rule-activity-owner.example/x.js');
        $this->rows->storedAt($stale, self::LONG_AGO);
        $this->rows->storedAt($matching, self::LONG_AGO);
        $this->counts->addHits('2001-04-20', self::STORE, [$matching], 3);
        $this->counts->addReport('2001-04-25', self::STORE, 50);
        $this->flagged('cookies.rule-activity-owner.example', 'rule_activity_tracker');

        $activities = $this->activity()->forRules(7);

        self::assertTrue($activities[$stale]->isStale());
        self::assertSame('cookies.rule-activity-owner.example', $activities[$stale]->getLikelyReplacement());
        self::assertFalse($activities[$matching]->isStale(), 'It held something back within 30 days.');
        self::assertFalse($activities[$recent]->isStale(), 'It was stored too recently.');
    }

    #[Config(VisitSettings::XML_PATH_COUNT_VISITS, '0')]
    public function testWithoutAnyReportNoRuleIsStale(): void
    {
        $ruleId = $this->rows->storeRule(RuleTarget::ScriptSrc, 'static.rule-activity-owner.example/c/old.js');
        $this->rows->storedAt($ruleId, self::LONG_AGO);

        self::assertFalse(($this->activity()->forRules(7)[$ruleId] ?? null)?->isStale() ?? true);
    }

    /**
     * Store a waiting name a host set before a choice, reported in the stale window
     *
     * @param string $host
     * @param string $name without the prefix
     * @return void
     */
    private function flagged(string $host, string $name): void
    {
        $id = self::service(ObservationTableRows::class)->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . $name,
            ['initiator' => $host, 'status' => 'waiting']
        );
        self::service(SightingTableRows::class)->insertDay($id, '2001-05-10', self::STORE, 'before', 20);
    }

    /**
     * The activity on the test's clock, built by the container
     *
     * @return RuleActivityInterface
     */
    private function activity(): RuleActivityInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        $clock = new FixedClock(self::NOW);
        $flags = $objectManager->create(ObservationFlags::class, [
            'periods' => $objectManager->create(SharePeriods::class, ['clock' => $clock]),
        ]);
        $activity = $objectManager->create(RuleActivity::class, [
            'periods' => $objectManager->create(HitPeriods::class, ['clock' => $clock]),
            'replacements' => $objectManager->create(ReplacementHost::class, ['flags' => $flags]),
        ]);
        self::assertInstanceOf(RuleActivityInterface::class, $activity);

        return $activity;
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
