<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A raise lives or dies with the caller's transaction, and a number it was given is not given again
 *
 * The test's own transaction must really roll back, which a nested one inside the framework's isolation never
 * does, so it runs without isolation and removes the rows it committed.
 */
#[DbIsolation(false)]
class PolicyRevisionRollbackTest extends TestCase
{
    /**
     * @var int|null the highest revision before the test
     */
    private ?int $highestBefore = null;

    protected function setUp(): void
    {
        $this->highestBefore = $this->rows()->highest();
    }

    protected function tearDown(): void
    {
        $this->rows()->deleteAbove($this->highestBefore);
    }

    public function testARaiseRolledBackWithItsTransactionIsGoneAndItsNumberIsNotHandedOutAgain(): void
    {
        $connection = $this->rows()->connection();
        $current = $this->revision()->current();

        $connection->beginTransaction();
        try {
            $rolledBack = $this->revision()->raise(RevisionCause::Manual, 'Rolled back');
        } finally {
            $connection->rollBack();
        }

        self::assertSame($current, $this->revision()->current());
        self::assertSame([], $this->rows()->above($this->highestBefore));

        $kept = $this->revision()->raise(RevisionCause::Manual, 'Kept');

        self::assertGreaterThan($rolledBack, $kept);
        self::assertSame($kept, $this->revision()->current());
        self::assertSame(['revision' => $kept, 'cause' => 'manual', 'detail' => 'Kept'], $this->rows()->last());
    }

    public function testARaiseCommittedWithItsTransactionStays(): void
    {
        $connection = $this->rows()->connection();

        $connection->beginTransaction();
        $raised = $this->revision()->raise(RevisionCause::Manual, 'Committed');
        $connection->commit();

        self::assertSame($raised, $this->revision()->current());
        self::assertSame(0, $connection->getTransactionLevel());
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = Bootstrap::getObjectManager()->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = Bootstrap::getObjectManager()->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
