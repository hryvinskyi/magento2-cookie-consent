<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionReviewInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettings;
use Hryvinskyi\CookieConsent\Model\PolicyChange\PolicyChange;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFactsFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDecision;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDecisionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionDeclarer;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionReview;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStoreInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Verdict\DeclareVerdictAction;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRepository;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RecordingStep;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\DecidingTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The deciding half as the container wires it: the person's acts resolve, the generated factories of the facts
 * and the verdict build, and the decision holds an action for each kind of verdict — a close removes, a
 * declaration declares
 *
 * For the declaration the container's own policy change is replaced, for the test only, by one whose two steps
 * are recording stand-ins, and the classes on the path to it are built again around it, so the sandbox's caches and
 * snapshots stay as they were; afterwards the container's own is put back and the path built again around it.
 * The test runs without the isolating transaction, as declaring opens transactions of its own, and removes what it
 * made.
 */
#[DbIsolation(false)]
class DecidingWiringTest extends TestCase
{
    private const KNOWN = 'Cc Sug Test Provider';

    /**
     * The classes on the path from the decision to the policy change, built again around the test's
     */
    private const REBUILT = [
        SuggestionDecision::class,
        DeclareVerdictAction::class,
        SuggestionDeclarer::class,
        TrackerRepository::class,
    ];

    /**
     * The container's own policy change while the test's stands in for it
     *
     * @var PolicyChange|null
     */
    private ?PolicyChange $original = null;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $observations;

    /**
     * @var DecidingTableRows
     */
    private DecidingTableRows $rows;

    protected function setUp(): void
    {
        $this->observations = $this->get(ObservationTableRows::class);
        $this->rows = $this->get(DecidingTableRows::class);
        $this->cleanUp();
    }

    protected function tearDown(): void
    {
        $objectManager = $this->objectManager();
        SuggestionTableRows::inEveryCase([
            function () use ($objectManager): void {
                if ($this->original === null) {
                    return;
                }
                foreach (self::REBUILT as $class) {
                    $objectManager->removeSharedInstance($class);
                }
                $objectManager->addSharedInstance($this->original, PolicyChange::class);
                $this->original = null;
            },
            fn () => $this->cleanUp(),
        ]);
    }

    public function testThePersonsActsResolve(): void
    {
        self::assertInstanceOf(SuggestionReview::class, $this->get(SuggestionReviewInterface::class));
    }

    public function testTheContainersDecisionClosesANameADeclaredTrackerMatches(): void
    {
        $name = ObservationTableRows::PREFIX . 'wired_close';
        $id = $this->observations->insert(StorageKind::Cookie, $name);
        $this->rows->insertReviewedTracker($name, self::KNOWN);

        $declared = $this->get(SuggestionDecisionInterface::class)->act(
            $this->get(ObservationRepositoryInterface::class)->getById($id),
            $this->get(PolicyFactsFactoryInterface::class)->create(gmdate('Y-m-d'))
        );

        self::assertFalse($declared);
        self::assertNull($this->rows->observation($id));
    }

    #[Config(SuggestionSettings::XML_PATH_AUTO_DECLARE, '1')]
    public function testTheContainersDecisionDeclaresAStrongProposal(): void
    {
        $cleaned = new RecordingStep();
        $stored = new RecordingStep();
        $this->replacePolicyChange($cleaned, $stored);
        $this->rows->insertReviewedTracker(SuggestionTableRows::TRACKER_PREFIX . 'known', self::KNOWN);
        $name = ObservationTableRows::PREFIX . 'wired_declare';
        $id = $this->observations->insert(StorageKind::Cookie, $name, ['days_seen' => 2]);
        $observation = $this->get(ObservationRepositoryInterface::class)->getById($id);
        $this->get(SuggestionStoreInterface::class)->record(
            $id,
            'test_wired',
            gmdate('Y-m-d'),
            $this->get(SuggestionFactoryInterface::class)->create(
                $observation,
                'test_wired',
                'statistics',
                $name,
                0.9,
                true,
                self::KNOWN
            )
        );

        $declared = $this->get(SuggestionDecisionInterface::class)->act(
            $observation,
            $this->get(PolicyFactsFactoryInterface::class)->create(gmdate('Y-m-d'))
        );

        self::assertTrue($declared);
        self::assertSame('declared', ($this->rows->observation($id) ?? [])['status'] ?? null);
        self::assertSame(1, $this->rows->cookieTrackers($name));
        $change = $this->get(PolicyChange::class);
        $change->flush();
        self::assertCount(1, $cleaned->calls);
        self::assertCount(1, $stored->calls);
    }

    /**
     * Put a policy change with recording steps into the container, and build the path to it again
     *
     * @param RecordingStep $cleaned
     * @param RecordingStep $stored
     * @return void
     */
    private function replacePolicyChange(RecordingStep $cleaned, RecordingStep $stored): void
    {
        $objectManager = $this->objectManager();
        $this->original = $this->get(PolicyChange::class);
        foreach (self::REBUILT as $class) {
            $objectManager->removeSharedInstance($class);
        }
        $change = $objectManager->create(
            PolicyChange::class,
            ['steps' => ['clean_caches' => $cleaned, 'ensure_snapshots' => $stored]]
        );
        self::assertInstanceOf(PolicyChange::class, $change);
        $objectManager->addSharedInstance($change, PolicyChange::class);
    }

    /**
     * Remove what the test made, every step whatever the others do
     *
     * @return void
     */
    private function cleanUp(): void
    {
        SuggestionTableRows::inEveryCase([
            fn () => $this->observations->removeTestRows(),
            fn () => $this->rows->removeTrackersStartingWith(ObservationTableRows::PREFIX),
            fn () => $this->rows->removeTrackersStartingWith(SuggestionTableRows::TRACKER_PREFIX),
        ]);
    }

    private function objectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }

    /**
     * The container's shared instance of the type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $object = $this->objectManager()->get($type);
        self::assertInstanceOf($type, $object);

        return $object;
    }
}
