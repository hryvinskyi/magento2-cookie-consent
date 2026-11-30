<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The policy revision through the real container and the revision table
 */
#[DbIsolation(true)]
class PolicyRevisionTest extends TestCase
{
    public function testAfterInstallationTheRevisionIsOneWithTheInstalledRow(): void
    {
        self::assertSame(1, $this->revision()->current());
        self::assertSame([['revision' => 1, 'cause' => 'installed', 'detail' => '']], $this->rows()->all());
    }

    public function testTwoRaisesReturnTwoIncreasingNumbersAndTheSecondIsCurrent(): void
    {
        $before = $this->revision()->current();

        $first = $this->revision()->raise(RevisionCause::Manual, ' Texts reviewed ');
        $second = $this->revision()->raise(RevisionCause::CategoryAdded, 'own');

        self::assertGreaterThan($before, $first);
        self::assertGreaterThan($first, $second);
        self::assertSame($second, $this->revision()->current());
        self::assertSame(
            [
                ['revision' => $first, 'cause' => 'manual', 'detail' => 'Texts reviewed'],
                ['revision' => $second, 'cause' => 'category_added', 'detail' => 'own'],
            ],
            $this->rows()->above($before)
        );
    }

    /**
     * The table hands out the numbers, so the first raise on a table that held rows before is not 2: deleting
     * rows does not lower the identity counter. What holds is that the base row is written first and the raise
     * is higher than it.
     */
    public function testOnAnEmptiedTableTheRevisionIsOneAndTheFirstRaiseWritesTheBaseRowFirst(): void
    {
        $this->rows()->deleteAll();

        self::assertSame(1, $this->revision()->current());
        $raised = $this->revision()->raise(RevisionCause::Manual, 'After emptying');

        self::assertGreaterThan(1, $raised);
        self::assertSame($raised, $this->revision()->current());
        self::assertSame(
            [
                ['revision' => 1, 'cause' => 'installed', 'detail' => ''],
                ['revision' => $raised, 'cause' => 'manual', 'detail' => 'After emptying'],
            ],
            $this->rows()->all()
        );
    }

    public function testARefusedRaiseWritesNothing(): void
    {
        $before = $this->rows()->all();

        try {
            $this->revision()->raise(RevisionCause::Installed);
            self::fail('The installation\'s cause was raised.');
        } catch (InvalidRevisionException $exception) {
            self::assertSame(InvalidRevisionReason::Cause, $exception->getReason());
        }

        self::assertSame($before, $this->rows()->all());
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
