<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Setup;

use Hryvinskyi\CookieConsent\Setup\Patch\Data\SeedRevision;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The installation writes revision 1 once, and only into an empty history
 */
#[DbIsolation(true)]
class SeedRevisionTest extends TestCase
{
    public function testApplyingThePatchAgainAddsNothing(): void
    {
        $before = $this->rows()->all();

        $this->patch()->apply();

        self::assertSame($before, $this->rows()->all());
        self::assertSame([['revision' => 1, 'cause' => 'installed', 'detail' => '']], $before);
    }

    public function testOnAnEmptyHistoryThePatchWritesRevisionOne(): void
    {
        $this->rows()->deleteAll();

        $this->patch()->apply();

        self::assertSame([['revision' => 1, 'cause' => 'installed', 'detail' => '']], $this->rows()->all());
    }

    private function patch(): SeedRevision
    {
        $patch = Bootstrap::getObjectManager()->create(SeedRevision::class);
        self::assertInstanceOf(SeedRevision::class, $patch);

        return $patch;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = Bootstrap::getObjectManager()->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
