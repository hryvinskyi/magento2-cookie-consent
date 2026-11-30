<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDecisionInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DraftDeclaration;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationDecision;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\FailingDeclarationResource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\DecidingTableRows;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A person's decisions on the inbox through the real container and tables: a declaration from a draft with its
 * texts, stamp and rule in one transaction, a host already held back, several declared and ignored at once,
 * restoring, and undoing or reviewing an automatic declaration
 *
 * A declaration commits its own transaction and a refused one rolls it back; neither can be seen inside the
 * isolating transaction, so these tests run without it and remove what they made in every case: the observations by
 * the test prefix, every tracker whose pattern starts with it, and every rule of the test's host. The announced
 * policy change is flushed afterwards.
 */
#[DbIsolation(false)]
class ObservationDecisionTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'ccdec_';
    private const DOMAIN = 'ccdecide-test.example';
    private const HOST = 'static.' . self::DOMAIN;
    private const ACTOR = 'jane.admin';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $table;

    /**
     * @var DecidingTableRows
     */
    private DecidingTableRows $rows;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->table = $this->get(ObservationTableRows::class);
        $this->rows = $this->get(DecidingTableRows::class);
        $this->cleanUp();
    }

    protected function tearDown(): void
    {
        $this->cleanUp();
        $this->get(PolicyChangeInterface::class)->flush();
    }

    public function testADeclarationWritesTheTrackerItsTextsTheStampedObservationAndTheRuleTogether(): void
    {
        $id = $this->insert('drafted', ['initiator' => self::HOST]);
        $draft = $this->get(ObservationDraftFactoryInterface::class)->create(
            'statistics',
            '',
            'Example Analytics',
            'https://example.com/privacy',
            'Counts visits.',
            '1 year',
            true
        );

        $outcome = $this->decision()->declare($id, $draft, self::ACTOR);

        self::assertSame(DeclareResult::Declared, $outcome->getResult());
        $tracker = $this->trackers()->getById((int) $outcome->getTrackerId());
        self::assertSame(self::PREFIX . 'drafted', $tracker->getPattern());
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $tracker->getSource());
        self::assertTrue($tracker->isReviewed());
        self::assertSame('Example Analytics', $tracker->getProvider());
        self::assertSame('https://example.com/privacy', $tracker->getProviderUrl());
        $text = $tracker->getText(0);
        self::assertNotNull($text, 'The texts are the default text of every store view.');
        self::assertSame('Counts visits.', $text->getPurpose());
        self::assertSame('1 year', $text->getRetention());
        $row = $this->rows->observation($id) ?? [];
        self::assertSame('declared', $row['status'] ?? null);
        self::assertSame((string) $outcome->getTrackerId(), $this->text($row['tracker_id'] ?? null));
        self::assertSame(self::ACTOR, $row['decided_by'] ?? null);
        self::assertNotNull($row['decided_at'] ?? null);
        self::assertSame(HoldBackResult::Created, $outcome->getHoldBack());
        $rule = $this->rules()->getById((int) $outcome->getRuleId());
        self::assertSame(RuleTarget::ScriptSrc, $rule->getTarget());
        self::assertSame([self::HOST], $rule->getPatterns());
        self::assertSame('statistics', $rule->getCategoryCode());
        self::assertSame(RuleOrigin::Observed, $rule->getOrigin());
        self::assertSame('Example Analytics', $rule->getLabel());
        self::assertSame(0, $this->table->connection()->getTransactionLevel());
    }

    public function testAFailureAfterTheTrackerIsStoredLeavesNothingBehind(): void
    {
        $id = $this->insert('failing', ['initiator' => self::HOST]);
        $declaration = $this->objectManager->create(
            DraftDeclaration::class,
            ['rows' => $this->objectManager->create(FailingDeclarationResource::class)]
        );
        $decision = $this->objectManager->create(ObservationDecision::class, ['declaration' => $declaration]);
        self::assertInstanceOf(ObservationDecision::class, $decision);

        try {
            $decision->declare(
                $id,
                $this->get(ObservationDraftFactoryInterface::class)->create('statistics', '', '', '', 'x', '', true),
                self::ACTOR
            );
            self::fail('A declaration whose observation could not be stored succeeded.');
        } catch (CouldNotSaveException) {
            self::assertSame(0, $this->rows->cookieTrackers(self::PREFIX . 'failing'), 'The tracker is gone with it.');
        }

        $row = $this->rows->observation($id) ?? [];
        self::assertSame('waiting', $row['status'] ?? null);
        self::assertNull($row['decided_at'] ?? null);
        self::assertSame([], $this->testRules());
        self::assertSame(0, $this->table->connection()->getTransactionLevel());
    }

    public function testAHostARuleAlreadyHoldsBackIsNamedAndNoSecondRuleIsCreated(): void
    {
        $existing = $this->rules()->save($this->get(BlockingRuleFactoryInterface::class)->create(
            RuleTarget::ScriptSrc,
            '*.' . self::DOMAIN,
            'marketing',
            'Ccdecide scripts'
        ));
        $id = $this->insert('held_back', ['initiator' => self::HOST]);

        $outcome = $this->decision()->declare(
            $id,
            $this->get(ObservationDraftFactoryInterface::class)->create('statistics', '', '', '', '', '', true),
            self::ACTOR
        );

        self::assertSame(DeclareResult::Declared, $outcome->getResult());
        self::assertSame(HoldBackResult::Existing, $outcome->getHoldBack());
        self::assertSame($existing->getId(), $outcome->getRuleId());
        self::assertSame('marketing', $outcome->getRuleCategoryCode());
        self::assertSame('Ccdecide scripts', $outcome->getRuleLabel());
        self::assertCount(1, $this->testRules());
    }

    public function testSeveralAreDeclaredEachOnItsOwnAndSeveralIgnoredStamped(): void
    {
        $first = $this->insert('bulk_first');
        $ignored = $this->insert('bulk_ignored', ['status' => 'ignored']);
        $second = $this->insert('bulk_second');
        $noise = $this->insert('noise_one');
        $more = $this->insert('noise_two');

        $outcomes = $this->decision()->declareMany([$first, $ignored, $second], 'marketing', self::ACTOR);
        $ignoredCount = $this->decision()->ignore([$noise, $more, $first], self::ACTOR);

        self::assertSame(
            [DeclareResult::Declared, DeclareResult::NotWaiting, DeclareResult::Declared],
            array_map(static fn (DeclareOutcomeInterface $outcome): DeclareResult => $outcome->getResult(), $outcomes)
        );
        $second = $this->trackers()->getById((int) $outcomes[2]->getTrackerId());
        self::assertSame('marketing', $second->getCategoryCode());
        self::assertSame(2, $ignoredCount, 'A declared observation is passed over.');
        foreach ([$noise, $more] as $id) {
            $row = $this->rows->observation($id) ?? [];
            self::assertSame('ignored', $row['status'] ?? null);
            self::assertSame('1', $this->text($row['is_auto_barred'] ?? null));
            self::assertSame(self::ACTOR, $row['decided_by'] ?? null);
        }
        self::assertSame([], $this->testRules(), 'Several at once never create a rule.');
    }

    public function testRestoringClearsTheStamp(): void
    {
        $id = $this->insert('restored');
        $decision = $this->decision();
        $decision->ignore([$id], self::ACTOR);

        $decision->restore($id);

        $row = $this->rows->observation($id) ?? [];
        self::assertSame('waiting', $row['status'] ?? null);
        self::assertNull($row['decided_at'] ?? null);
        self::assertSame('', $row['decided_by'] ?? null);
    }

    public function testAnAutomaticDeclarationIsMarkedReviewedByThePersonOrUndone(): void
    {
        $reviewedTracker = $this->automaticTracker('to_review');
        $reviewed = $this->insert('to_review', [
            'status' => 'declared',
            'tracker_id' => $reviewedTracker,
            'decided_at' => gmdate('Y-m-d H:i:s', time() - 86400),
        ]);
        $undoneTracker = $this->automaticTracker('to_undo');
        $undone = $this->insert('to_undo', [
            'status' => 'declared',
            'tracker_id' => $undoneTracker,
            'decided_at' => gmdate('Y-m-d H:i:s', time() - 86400),
        ]);
        $decision = $this->decision();

        $decision->markReviewed($reviewedTracker, self::ACTOR);
        $decision->undo($undoneTracker);

        self::assertTrue($this->trackers()->getById($reviewedTracker)->isReviewed());
        $row = $this->rows->observation($reviewed) ?? [];
        self::assertSame('declared', $row['status'] ?? null, 'The row stays until the prune.');
        self::assertSame(self::ACTOR, $row['decided_by'] ?? null);
        self::assertNull($this->rows->tracker($undoneTracker));
        $row = $this->rows->observation($undone) ?? [];
        self::assertSame('waiting', $row['status'] ?? null);
        self::assertSame('1', $this->text($row['is_auto_barred'] ?? null));
        self::assertNull($row['decided_at'] ?? null);
    }

    private function decision(): ObservationDecisionInterface
    {
        return $this->get(ObservationDecisionInterface::class);
    }

    /**
     * Store a tracker of the name with the test prefix as the advising run declares one, not reviewed; its id
     */
    private function automaticTracker(string $suffix): int
    {
        $id = $this->trackers()->save($this->get(TrackerFactoryInterface::class)->proposed(
            self::PREFIX . $suffix,
            StorageKind::Cookie,
            'statistics',
            '',
            '',
            '',
            '',
            'ccdecideadvisor',
            0.9,
            false
        ))->getId();
        self::assertNotNull($id);

        return $id;
    }

    /**
     * Store a waiting cookie observation named with the test prefix; its id
     *
     * @param string $suffix
     * @param array<string, int|string|null> $columns
     * @return int
     */
    private function insert(string $suffix, array $columns = []): int
    {
        $id = $this->table->insert(StorageKind::Cookie, self::PREFIX . $suffix, $columns);
        self::assertGreaterThan(0, $id);

        return $id;
    }

    /**
     * Every stored rule with a pattern of the test's host
     *
     * @return list<BlockingRuleInterface>
     */
    private function testRules(): array
    {
        return array_values(array_filter(
            $this->rules()->getList(),
            static fn (BlockingRuleInterface $rule): bool => array_filter(
                $rule->getPatterns(),
                static fn (string $pattern): bool => str_ends_with($pattern, self::DOMAIN)
            ) !== []
        ));
    }

    /**
     * Remove what the tests made, every step whatever the others do
     */
    private function cleanUp(): void
    {
        $steps = [
            fn () => $this->table->removeTestRows(),
            fn () => $this->rows->removeTrackersStartingWith(self::PREFIX),
            function (): void {
                foreach ($this->testRules() as $rule) {
                    $this->rules()->deleteById((int) $rule->getId());
                }
            },
        ];
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable) {
                continue;
            }
        }
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function trackers(): TrackerRepositoryInterface
    {
        return $this->get(TrackerRepositoryInterface::class);
    }

    private function rules(): BlockingRuleRepositoryInterface
    {
        return $this->get(BlockingRuleRepositoryInterface::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function get(string $class): object
    {
        $object = $this->objectManager->get($class);
        self::assertInstanceOf($class, $object);

        return $object;
    }
}
