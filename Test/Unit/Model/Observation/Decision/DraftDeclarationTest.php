<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DraftDeclaration;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\HostHoldBack;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\ObservationDraft;
use Hryvinskyi\CookieConsent\Model\Observation\DeclarationChecks;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\BlockingRuleFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\DeclareOutcomeFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\RuleStoreFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\TextRecordingTrackerFactory;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DeclaredTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\TrackerRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\CouldNotSaveException;
use PHPUnit\Framework\TestCase;

/**
 * One declaration from a draft: tracker, observation and rule commit together or not at all, an existing rule is
 * named instead of a new one, and every refusal is an outcome
 */
class DraftDeclarationTest extends TestCase
{
    private const HOST = 'static.example-analytics.com';

    /**
     * @var ObservationTableFake
     */
    private ObservationTableFake $table;

    /**
     * @var TrackerRepositoryFake
     */
    private TrackerRepositoryFake $trackers;

    /**
     * @var TextRecordingTrackerFactory
     */
    private TextRecordingTrackerFactory $trackerFactory;

    /**
     * @var RuleStoreFake
     */
    private RuleStoreFake $rules;

    /**
     * @var DeclaredTrackersFake
     */
    private DeclaredTrackersFake $declared;

    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    /**
     * @var DecisionStamp
     */
    private DecisionStamp $stamp;

    protected function setUp(): void
    {
        $this->table = new ObservationTableFake();
        $this->trackers = new TrackerRepositoryFake($this->table);
        $this->trackerFactory = new TextRecordingTrackerFactory();
        $this->rules = new RuleStoreFake($this->table);
        $this->declared = new DeclaredTrackersFake();
        $this->cache = new ConsentCacheFake();
        $this->stamp = new DecisionStamp('jane.admin', 1794571200);
    }

    public function testADraftDeclaresTheTrackerWithItsTextsAndTheStampedObservationInOneTransaction(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);

        $outcome = $this->declaration()->declare($id, $this->draft(provider: 'Example Analytics'), $this->stamp);

        self::assertSame(DeclareResult::Declared, $outcome->getResult());
        self::assertTrue($outcome->isDeclared());
        self::assertSame('_ex_session', $outcome->getName());
        self::assertSame('_ex_session', $outcome->getTrackerPattern(), 'An empty pattern declares the name itself.');
        self::assertSame('statistics', $outcome->getCategoryCode());
        self::assertSame(HoldBackResult::None, $outcome->getHoldBack(), 'Holding back was not asked for.');
        self::assertSame(
            [[
                'pattern' => '_ex_session',
                'kind' => 'cookie',
                'category' => 'statistics',
                'provider' => 'Example Analytics',
                'provider_url' => 'https://example.com/privacy',
                'purpose' => 'Counts visits.',
                'retention' => '1 year',
            ]],
            $this->trackerFactory->observedWith
        );
        $tracker = $this->trackers->getById((int) $outcome->getTrackerId());
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $tracker->getSource());
        self::assertSame([true], $this->trackers->savedInTransaction);
        self::assertSame(['open', 'commit'], $this->table->transactions);
        self::assertSame(ObservationStatus::Declared->value, $this->table->rows[$id]['status']);
        self::assertSame($outcome->getTrackerId(), $this->table->rows[$id]['tracker_id']);
        self::assertSame($this->stamp, $this->table->stamps[$id]);
        self::assertSame([], $this->rules->saved);
        self::assertSame([[KnownNames::CACHE_TAG]], $this->cache->cleaned);
    }

    public function testAProviderTypedAsTheStoresNameDeclaresTheStoreAsProvider(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_own_session');

        $this->declaration()->declare($id, $this->draft(provider: ' Northwind '), $this->stamp);

        self::assertSame(TrackerInterface::PROVIDER_STORE, $this->trackerFactory->observedWith[0]['provider']);
    }

    public function testHoldingBackTheHostCreatesAnObservedScriptRuleInTheSameTransaction(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);

        $outcome = $this->declaration()->declare(
            $id,
            $this->draft(provider: 'Example Analytics', holdBack: true),
            $this->stamp
        );

        self::assertSame(DeclareResult::Declared, $outcome->getResult());
        self::assertSame(HoldBackResult::Created, $outcome->getHoldBack());
        self::assertCount(1, $this->rules->saved);
        $rule = $this->rules->saved[0];
        self::assertSame(RuleTarget::ScriptSrc, $rule->getTarget());
        self::assertSame([self::HOST], $rule->getPatterns());
        self::assertSame('statistics', $rule->getCategoryCode(), 'The rule waits for the tracker\'s category.');
        self::assertSame(RuleOrigin::Observed, $rule->getOrigin());
        self::assertSame('Example Analytics', $rule->getLabel());
        self::assertSame('Example Analytics', $rule->getProvider());
        self::assertTrue($rule->isActive());
        self::assertSame([true], $this->rules->savedInTransaction);
        self::assertSame(['open', 'commit'], $this->table->transactions);
        self::assertSame($rule->getId(), $outcome->getRuleId());
        self::assertSame(self::HOST, $outcome->getRuleHost());
        self::assertSame('statistics', $outcome->getRuleCategoryCode());
        self::assertTrue($outcome->isRuleActive());
    }

    public function testARuleWithoutAProviderIsNamedByTheHost(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);

        $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(self::HOST, $this->rules->saved[0]->getLabel());
    }

    public function testANameWithoutAHostGetsNoRuleThoughOneWasAskedFor(): void
    {
        $id = $this->table->seed(StorageKind::LocalStorage, 'wishlist_guest');

        $outcome = $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(DeclareResult::Declared, $outcome->getResult());
        self::assertSame(HoldBackResult::None, $outcome->getHoldBack());
        self::assertSame([], $this->rules->saved);
        self::assertSame(0, $this->rules->reads, 'Without a host the rules are not even read.');
    }

    public function testAHostAStoredRuleAlreadyHasIsNamedAndNoRuleIsCreated(): void
    {
        $this->rules->rules[] = new BlockingRuleFake(
            RuleTarget::ScriptSrc,
            self::HOST,
            'marketing',
            'Analytics scripts',
            false,
            42
        );
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);

        $outcome = $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(DeclareResult::Declared, $outcome->getResult(), 'An existing rule is not a failure.');
        self::assertSame(HoldBackResult::Existing, $outcome->getHoldBack());
        self::assertSame(42, $outcome->getRuleId());
        self::assertSame('Analytics scripts', $outcome->getRuleLabel());
        self::assertSame('marketing', $outcome->getRuleCategoryCode());
        self::assertFalse($outcome->isRuleActive(), 'The page can say that rule is switched off.');
        self::assertSame([], $this->rules->saved);
        self::assertSame(['open', 'commit'], $this->table->transactions);
    }

    public function testAHostAnActiveWildcardRuleAlreadyHoldsBackIsNamedAndNoRuleIsCreated(): void
    {
        $this->rules->rules[] = new BlockingRuleFake(
            RuleTarget::ScriptSrc,
            '*.example-analytics.com',
            'statistics',
            '',
            true,
            7
        );
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);

        $outcome = $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(HoldBackResult::Existing, $outcome->getHoldBack());
        self::assertSame(7, $outcome->getRuleId());
        self::assertSame(self::HOST, $outcome->getRuleHost());
        self::assertSame([], $this->rules->saved);
    }

    public function testATrackerRuleRefusalRollsBackAndIsTheOutcome(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);
        $this->trackers->refusal = TrackerRuleReason::CategoryUnknown;

        $outcome = $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(DeclareResult::TrackerRefused, $outcome->getResult());
        self::assertSame('category_unknown', $outcome->getRefusalDetail());
        self::assertFalse($outcome->isDeclared());
        self::assertNull($outcome->getTrackerId());
        self::assertSame(['open', 'rollback'], $this->table->transactions);
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertSame([], $this->table->stamps);
        self::assertSame([], $this->rules->saved);
        self::assertSame([], $this->cache->cleaned);
    }

    public function testARuleRefusalAfterTheTrackerRollsEverythingBack(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);
        $this->rules->refusal = BlockingRuleReason::PatternTaken;

        $outcome = $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(DeclareResult::RuleRefused, $outcome->getResult());
        self::assertSame('pattern_taken', $outcome->getRefusalDetail());
        self::assertSame([true], $this->trackers->savedInTransaction, 'The tracker was saved before the rule.');
        self::assertSame(['open', 'rollback'], $this->table->transactions);
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertNull($this->table->rows[$id]['tracker_id']);
        self::assertSame([], $this->table->stamps);
    }

    public function testARuleSaveThatFailsRollsEverythingBackAndIsAnError(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session', ['initiator' => self::HOST]);
        $this->rules->failure = new \RuntimeException('The rule table refuses the write.');

        try {
            $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);
            self::fail('A failed rule save was not reported.');
        } catch (CouldNotSaveException $e) {
            self::assertInstanceOf(\RuntimeException::class, $e->getPrevious());
        }

        self::assertSame(['open', 'rollback'], $this->table->transactions);
        self::assertSame(ObservationStatus::Waiting->value, $this->table->rows[$id]['status']);
        self::assertSame([], $this->table->stamps);
    }

    public function testAnObservationDecidedMeanwhileRollsBackAsNotWaiting(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session');
        $race = new class ($this->table, $id) extends TrackerRepositoryFake {
            public function __construct(private readonly ObservationTableFake $racing, private readonly int $raced)
            {
                parent::__construct($racing);
            }

            public function save(TrackerInterface $tracker): TrackerInterface
            {
                $this->racing->rows[$this->raced]['status'] = ObservationStatus::Ignored->value;

                return parent::save($tracker);
            }
        };
        $this->trackers = $race;

        $outcome = $this->declaration()->declare($id, $this->draft(), $this->stamp);

        self::assertSame(DeclareResult::NotWaiting, $outcome->getResult());
        self::assertSame(['open', 'rollback'], $this->table->transactions);
    }

    public function testAPatternThatDoesNotMatchTheNameIsRefusedBeforeAnythingIsWritten(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session');

        $outcome = $this->declaration()->declare($id, $this->draft(pattern: '_other*'), $this->stamp);

        self::assertSame(DeclareResult::PatternMismatch, $outcome->getResult());
        self::assertSame([], $this->trackerFactory->observedWith);
        self::assertSame([], $this->table->transactions);
    }

    public function testAWildcardPatternThatMatchesTheNameIsDeclared(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session_9f2');

        $outcome = $this->declaration()->declare($id, $this->draft(pattern: '_ex_session_*'), $this->stamp);

        self::assertSame('_ex_session_*', $outcome->getTrackerPattern());
    }

    public function testAnObservationNoLongerWaitingOrGoneIsRefused(): void
    {
        $ignored = $this->table->seed(StorageKind::Cookie, '_ignored', ['status' => ObservationStatus::Ignored->value]);

        $notWaiting = $this->declaration()->declare($ignored, $this->draft(), $this->stamp);
        $gone = $this->declaration()->declare(404, $this->draft(), $this->stamp);

        self::assertSame(DeclareResult::NotWaiting, $notWaiting->getResult());
        self::assertSame('_ignored', $notWaiting->getName());
        self::assertSame(DeclareResult::Gone, $gone->getResult());
        self::assertSame('', $gone->getName());
        self::assertSame([], $this->table->transactions);
    }

    public function testANameADeclaredTrackerAlreadyGivesIsClosedWithoutCreatingAnything(): void
    {
        $id = $this->table->seed(StorageKind::Cookie, '_ex_session_1', ['initiator' => self::HOST]);
        $existing = $this->trackers->hold(new TrackerFake('_ex_session_*', StorageKind::Cookie, 'marketing'));
        $this->declared->declared[] = (new DeclaredTrackerFactoryFake())->create(
            new TrackerPattern('_ex_session_*'),
            StorageKind::Cookie,
            'marketing'
        );

        $outcome = $this->declaration()->declare($id, $this->draft(holdBack: true), $this->stamp);

        self::assertSame(DeclareResult::AlreadyDeclared, $outcome->getResult());
        self::assertTrue($outcome->isDeclared());
        self::assertSame($existing->getId(), $outcome->getTrackerId());
        self::assertSame('marketing', $outcome->getCategoryCode());
        self::assertSame([], $this->trackerFactory->observedWith);
        self::assertSame([], $this->rules->saved);
        self::assertArrayNotHasKey($id, $this->table->rows);
    }

    private function draft(string $pattern = '', string $provider = '', bool $holdBack = false): ObservationDraft
    {
        return new ObservationDraft(
            'statistics',
            $pattern,
            $provider,
            'https://example.com/privacy',
            'Counts visits.',
            '1 year',
            $holdBack
        );
    }

    private function declaration(): DraftDeclaration
    {
        return new DraftDeclaration(
            new ObservationRepositoryFake($this->table),
            $this->table,
            $this->trackerFactory,
            $this->trackers,
            new DeclarationChecks(
                new TrackerPatternFactoryFake(),
                $this->declared,
                new TrackerMatcherFactoryFake(),
                $this->trackers
            ),
            new HostHoldBack(
                $this->rules,
                new BlockingRuleFactoryFake(),
                new RulePatternFactoryFake(),
                new RuleEntryFactoryFake(),
                new RuleSetFactoryFake()
            ),
            new DeclareOutcomeFactoryFake(),
            new KnownNames($this->table, $this->cache),
            new StoreProviderFake([0 => 'Northwind'])
        );
    }
}
