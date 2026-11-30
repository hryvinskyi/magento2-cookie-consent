<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\ObservationInboxInterface;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationInbox;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\FailingDeclarationResource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A person's acts on the inbox through the real container and database
 *
 * A classification commits its own transaction, and a refused one rolls it back; neither can be observed inside
 * the isolating transaction, so these tests run without it and remove what they stored: every observation carries
 * the test prefix and every tracker a test causes is deleted, after which the announced policy change is flushed.
 */
#[DbIsolation(false)]
class ObservationInboxTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $rows;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $rows = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $rows);
        $this->rows = $rows;
        $this->rows->removeTestRows();
        $this->removeTestTrackers();
    }

    protected function tearDown(): void
    {
        $this->removeTestTrackers();
        $this->rows->removeTestRows();
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
    }

    public function testClassifyingCreatesTheTrackerAndClosesTheObservation(): void
    {
        $name = self::PREFIX . 'classified';
        $id = $this->rows->insert(StorageKind::Cookie, $name);

        $tracker = $this->inbox()->classify($id, 'statistics', $name);

        $stored = $this->trackers()->find(StorageKind::Cookie, $name);
        self::assertNotNull($stored);
        self::assertSame($stored->getId(), $tracker->getId());
        self::assertSame('statistics', $stored->getCategoryCode());
        self::assertTrue($stored->isReviewed());
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $stored->getSource(), 'The shop saw the name first.');
        self::assertSame(TrackerInterface::ORIGIN_MANUAL, $stored->getOrigin());
        $observation = $this->observations()->getById($id);
        self::assertSame('declared', $observation->getStatus()->value);
        self::assertSame($tracker->getId(), $observation->getTrackerId());
        self::assertSame(0, $this->rows->connection()->getTransactionLevel());
    }

    public function testWhenTheTrackerRulesRefuseNothingChanges(): void
    {
        $name = self::PREFIX . 'refused';
        $id = $this->rows->insert(StorageKind::Cookie, $name);

        try {
            $this->inbox()->classify($id, 'no_such_category', $name);
            self::fail('A tracker in a category that does not exist was declared.');
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::CategoryUnknown, $e->getReason());
        }

        self::assertNull($this->trackers()->find(StorageKind::Cookie, $name));
        self::assertSame('waiting', $this->observations()->getById($id)->getStatus()->value);
        self::assertSame(0, $this->rows->connection()->getTransactionLevel());
    }

    public function testWhenTheObservationCannotBeClosedTheSavedTrackerIsRolledBack(): void
    {
        $name = self::PREFIX . 'held';
        $id = $this->rows->insert(StorageKind::Cookie, $name);
        $inbox = $this->objectManager->create(
            ObservationInbox::class,
            ['rows' => $this->objectManager->create(FailingDeclarationResource::class)]
        );
        self::assertInstanceOf(ObservationInbox::class, $inbox);

        try {
            $inbox->classify($id, 'statistics', $name);
            self::fail('The classification succeeded although the observation could not be closed.');
        } catch (CouldNotSaveException) {
            self::assertNull(
                $this->trackers()->find(StorageKind::Cookie, $name),
                'The tracker saved inside the transaction is gone with it.'
            );
        }

        self::assertSame('waiting', $this->observations()->getById($id)->getStatus()->value);
        self::assertSame(0, $this->rows->connection()->getTransactionLevel());
    }

    public function testClassifyingANameAlreadyDeclaredRemovesTheObservationAndReturnsThatTracker(): void
    {
        $name = self::PREFIX . 'covered_1';
        $id = $this->rows->insert(StorageKind::Cookie, $name);
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $existing = $this->trackers()->save(
            $factory->manual(self::PREFIX . 'covered_*', StorageKind::Cookie, 'marketing')
        );

        $tracker = $this->inbox()->classify($id, 'statistics', $name);

        self::assertSame($existing->getId(), $tracker->getId());
        self::assertNull($this->trackers()->find(StorageKind::Cookie, $name), 'No tracker was created.');
        self::assertNull($this->observations()->find(StorageKind::Cookie, $name));
    }

    public function testAPatternThatDoesNotMatchTheNameIsRefused(): void
    {
        $id = $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'mismatch');

        try {
            $this->inbox()->classify($id, 'statistics', self::PREFIX . 'other*');
            self::fail('A pattern that does not match the name was declared.');
        } catch (ObservationRuleException $e) {
            self::assertSame(ObservationRuleReason::PatternMismatch, $e->getReason());
        }
        self::assertSame('waiting', $this->observations()->getById($id)->getStatus()->value);
    }

    public function testIgnoringThenRestoringKeepsTheBarAndAnActFromTheWrongStatusIsRefused(): void
    {
        $id = $this->rows->insert(StorageKind::SessionStorage, self::PREFIX . 'noise');
        $inbox = $this->inbox();

        $inbox->ignore($id);
        $ignored = $this->observations()->getById($id);
        self::assertSame('ignored', $ignored->getStatus()->value);
        self::assertTrue($ignored->isAutoBarred());

        try {
            $inbox->ignore($id);
            self::fail('An ignored observation was ignored again.');
        } catch (ObservationRuleException $e) {
            self::assertSame(ObservationRuleReason::Status, $e->getReason());
        }

        $inbox->restore($id);
        $restored = $this->observations()->getById($id);
        self::assertSame('waiting', $restored->getStatus()->value);
        self::assertTrue($restored->isAutoBarred(), 'The bar stays.');
    }

    private function inbox(): ObservationInboxInterface
    {
        $inbox = $this->objectManager->get(ObservationInboxInterface::class);
        self::assertInstanceOf(ObservationInboxInterface::class, $inbox);

        return $inbox;
    }

    private function observations(): ObservationRepositoryInterface
    {
        $observations = $this->objectManager->get(ObservationRepositoryInterface::class);
        self::assertInstanceOf(ObservationRepositoryInterface::class, $observations);

        return $observations;
    }

    private function trackers(): TrackerRepositoryInterface
    {
        $trackers = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $trackers);

        return $trackers;
    }

    /**
     * Delete every tracker a test of this class may have stored
     *
     * @return void
     */
    private function removeTestTrackers(): void
    {
        $patterns = [
            self::PREFIX . 'classified',
            self::PREFIX . 'refused',
            self::PREFIX . 'held',
            self::PREFIX . 'covered_*',
            self::PREFIX . 'covered_1',
        ];
        foreach ($patterns as $pattern) {
            $tracker = $this->trackers()->find(StorageKind::Cookie, $pattern);
            $id = $tracker?->getId();
            if ($id !== null) {
                $this->trackers()->deleteById($id);
            }
        }
    }
}
