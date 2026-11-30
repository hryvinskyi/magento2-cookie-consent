<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Observed;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedPermissions;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\DecidingTableRows;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Bootstrap as TestBootstrap;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Observed page's reads and writes through the real admin, over observations stored as browsers reported them
 *
 * The list reads a tab, filtered and searched; a declaration with *Also add a blocking rule* stores the tracker, the
 * declared observation in the admin's name and a rule for the host with the observed origin; a bulk declaration
 * answers each outcome and leaves a name the tracker rules refuse waiting; ignoring and restoring stamp and clear the
 * observation; an automatic declaration is marked as reviewed in the admin's name or undone, its name waiting again.
 * Every answer carries the counts after it. Declarations commit their own transactions, so the database is not rolled
 * back between tests: every row a test stores is named with the test prefix and removed after it, the trackers'
 * change journal included, so no later test sees trackers added after the revision. The parent class adds the
 * access tests for the page's resource, on the declare endpoint.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(false)]
class ObservedWritesTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const LIST = 'backend/cookieconsent/observed/list';
    private const DECLARE = 'backend/cookieconsent/observed/declare';
    private const DECLARE_MANY = 'backend/cookieconsent/observed/declareMany';
    private const IGNORE = 'backend/cookieconsent/observed/ignore';
    private const RESTORE = 'backend/cookieconsent/observed/restore';
    private const UNDO = 'backend/cookieconsent/observed/undo';
    private const REVIEW = 'backend/cookieconsent/observed/review';
    private const PREFIX = ObservationTableRows::PREFIX . 'ccobsw_';
    private const DOMAIN = 'ccobsw-test.example';
    private const HOST = 'static.' . self::DOMAIN;
    private const ADVISOR = 'ccobswadvisor';

    /**
     * @var string
     */
    protected $resource = ObservedPermissions::READ_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::DECLARE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Start from no test rows, and send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $this->draft(1));
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->cleanUp();
        $this->service(PolicyChangeInterface::class)->flush();
        parent::tearDown();
    }

    public function testTheListReadsATabSearchedByName(): void
    {
        $first = $this->insert('listed_one');
        $this->insert('listed_two');
        $this->insert('listed_ignored', ['status' => 'ignored']);

        $answer = $this->read(self::LIST, ['tab' => 'waiting', 'q' => self::PREFIX . 'listed_', 'offset' => '0']);

        $names = array_column((array) $this->at($answer, 'listing', 'rows'), 'name', 'id');
        self::assertSame(self::PREFIX . 'listed_one', $names[$first] ?? null);
        self::assertCount(2, $names);
        self::assertSame(2, $this->at($answer, 'listing', 'total'));
        self::assertIsInt($this->at($answer, 'counts', 'flagged'));
        $ignored = $this->read(self::LIST, ['tab' => 'ignored', 'q' => self::PREFIX . 'listed_']);
        self::assertCount(1, (array) $this->at($ignored, 'listing', 'rows'));
        self::assertSame(['error' => 'unknown_tab'], $this->read(self::LIST, ['tab' => 'everything'], 400));
    }

    public function testADeclarationWithTheRuleStoresTheTrackerTheDeclaredNameAndTheRuleForTheHost(): void
    {
        $id = $this->insert('drafted', ['initiator' => self::HOST]);

        $answer = $this->post(self::DECLARE, $this->draft($id, true));

        self::assertSame('declared', $this->at($answer, 'outcome', 'result'));
        self::assertTrue($this->at($answer, 'outcome', 'declared'));
        self::assertSame('created', $this->at($answer, 'outcome', 'holdBack'));
        self::assertSame(self::HOST, $this->at($answer, 'outcome', 'rule', 'host'));
        self::assertTrue($this->at($answer, 'outcome', 'rule', 'active'));
        $trackerId = $this->at($answer, 'outcome', 'trackerId');
        self::assertIsInt($trackerId);
        $tracker = $this->service(TrackerRepositoryInterface::class)->getById($trackerId);
        self::assertSame(self::PREFIX . 'drafted', $tracker->getPattern());
        self::assertSame('Example Analytics', $tracker->getProvider());
        self::assertTrue($tracker->isReviewed());
        $row = $this->rows()->observation($id) ?? [];
        self::assertSame('declared', $row['status'] ?? null);
        self::assertSame(TestBootstrap::ADMIN_NAME, $row['decided_by'] ?? null);
        $ruleId = $this->at($answer, 'outcome', 'rule', 'id');
        self::assertIsInt($ruleId);
        $rule = $this->service(BlockingRuleRepositoryInterface::class)->getById($ruleId);
        self::assertSame([self::HOST], $rule->getPatterns());
        self::assertSame(RuleOrigin::Observed, $rule->getOrigin());
        self::assertSame('statistics', $rule->getCategoryCode());
        self::assertIsInt($this->at($answer, 'counts', 'waiting'));
    }

    public function testABulkDeclarationAnswersEachOutcomeAndLeavesTheRefusedNameWaiting(): void
    {
        $added = $this->insert('bulk_added', ['initiator' => self::HOST]);
        // A name with a character no tracker pattern may hold: the tracker rules refuse it.
        $refused = $this->insert('bulk_refused=1');

        $answer = $this->post(self::DECLARE_MANY, ['ids' => [$added, $refused], 'category' => 'marketing']);

        $outcomes = array_column((array) $answer['outcomes'], null, 'id');
        self::assertSame('declared', $this->at($outcomes, $added, 'result'));
        self::assertSame('none', $this->at($outcomes, $added, 'holdBack'), 'several at once never hold a host back');
        self::assertSame('tracker_refused', $this->at($outcomes, $refused, 'result'));
        self::assertSame('pattern_invalid', $this->at($outcomes, $refused, 'detail'));
        self::assertFalse($this->at($outcomes, $refused, 'declared'));
        self::assertSame('declared', ($this->rows()->observation($added) ?? [])['status'] ?? null);
        self::assertSame('waiting', ($this->rows()->observation($refused) ?? [])['status'] ?? null);
        self::assertSame([], $this->testRules());
    }

    public function testIgnoringStampsTheNamesAndRestoringPutsOneBack(): void
    {
        $first = $this->insert('ignored_one');
        $second = $this->insert('ignored_two');

        $ignored = $this->post(self::IGNORE, ['ids' => [$first, $second]]);
        self::assertSame(2, $ignored['ignored']);
        $row = $this->rows()->observation($first) ?? [];
        self::assertSame('ignored', $row['status'] ?? null);
        self::assertSame(TestBootstrap::ADMIN_NAME, $row['decided_by'] ?? null);

        $this->post(self::RESTORE, ['id' => $first]);
        self::assertSame('waiting', ($this->rows()->observation($first) ?? [])['status'] ?? null);
        self::assertSame(['error' => 'not_ignored'], $this->post(self::RESTORE, ['id' => $first], 400));
        self::assertSame(['error' => 'unknown_observation'], $this->post(self::RESTORE, ['id' => 987654321], 400));
    }

    public function testAnAutomaticDeclarationIsMarkedReviewedInTheAdminsNameOrUndone(): void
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

        $listed = $this->read(self::LIST, ['tab' => 'declared', 'q' => self::PREFIX . 'to_']);
        $rows = array_column((array) $this->at($listed, 'listing', 'rows'), null, 'id');
        self::assertTrue($this->at($rows, $reviewed, 'tracker', 'automatic'));

        $this->post(self::REVIEW, ['tracker' => $reviewedTracker]);
        $this->post(self::UNDO, ['tracker' => $undoneTracker]);

        self::assertTrue($this->service(TrackerRepositoryInterface::class)->getById($reviewedTracker)->isReviewed());
        $row = $this->rows()->observation($reviewed) ?? [];
        self::assertSame(TestBootstrap::ADMIN_NAME, $row['decided_by'] ?? null);
        self::assertNull($this->rows()->tracker($undoneTracker));
        self::assertSame('waiting', ($this->rows()->observation($undone) ?? [])['status'] ?? null);
        self::assertSame(['error' => 'unknown_tracker'], $this->post(self::UNDO, ['tracker' => $undoneTracker], 400));
        self::assertSame(['error' => 'not_undoable'], $this->post(self::UNDO, ['tracker' => $reviewedTracker], 400));
    }

    public function testABodyOfTheWrongShapeIsRefusedWithAReason(): void
    {
        self::assertSame(['error' => 'body'], $this->post(self::DECLARE, ['id' => 1], 400));
        self::assertSame(['error' => 'body'], $this->post(self::DECLARE_MANY, ['ids' => [], 'category' => 'x'], 400));
        self::assertSame(['error' => 'body'], $this->post(self::IGNORE, ['ids' => 'all'], 400));
        self::assertSame(['error' => 'body'], $this->post(self::UNDO, [], 400));
    }

    /**
     * What the drawer sends for an observation
     *
     * @param int $id
     * @param bool $holdBack
     * @return array<string, mixed>
     */
    private function draft(int $id, bool $holdBack = false): array
    {
        return [
            'id' => $id,
            'category' => 'statistics',
            'pattern' => '',
            'provider' => 'Example Analytics',
            'providerUrl' => 'https://analytics.example/privacy',
            'purpose' => 'Counts visits.',
            'retention' => '1 year',
            'holdBackHost' => $holdBack,
        ];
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
        $id = $this->observations()->insert(StorageKind::Cookie, self::PREFIX . $suffix, $columns);
        self::assertGreaterThan(0, $id);

        return $id;
    }

    /**
     * Store a tracker of the name with the test prefix as the advising run declares one, not reviewed; its id
     *
     * @param string $suffix
     * @return int
     */
    private function automaticTracker(string $suffix): int
    {
        $id = $this->service(TrackerRepositoryInterface::class)->save(
            $this->service(TrackerFactoryInterface::class)->proposed(
                self::PREFIX . $suffix,
                StorageKind::Cookie,
                'statistics',
                '',
                '',
                '',
                '',
                self::ADVISOR,
                0.9,
                false
            )
        )->getId();
        self::assertNotNull($id);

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
            $this->service(BlockingRuleRepositoryInterface::class)->getList(),
            static fn (BlockingRuleInterface $rule): bool => array_filter(
                $rule->getPatterns(),
                static fn (string $pattern): bool => str_ends_with($pattern, self::DOMAIN)
            ) !== []
        ));
    }

    /**
     * Remove what the tests stored, every step whatever the others do
     *
     * @return void
     */
    private function cleanUp(): void
    {
        $steps = [
            fn () => $this->observations()->removeTestRows(),
            fn () => $this->rows()->removeTrackersStartingWith(self::PREFIX),
            function (): void {
                foreach ($this->testRules() as $rule) {
                    $this->service(BlockingRuleRepositoryInterface::class)->deleteById((int) $rule->getId());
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

    private function observations(): ObservationTableRows
    {
        return $this->service(ObservationTableRows::class);
    }

    private function rows(): DecidingTableRows
    {
        return $this->service(DecidingTableRows::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $object = $this->testObjectManager()->get($class);
        self::assertInstanceOf($class, $object);

        return $object;
    }
}
