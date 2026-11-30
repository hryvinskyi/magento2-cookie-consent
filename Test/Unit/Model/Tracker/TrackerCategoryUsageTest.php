<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCategoryUsage;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerRowsFake;
use PHPUnit\Framework\TestCase;

/**
 * A category is in use exactly when a stored tracker names it, and the answer is the table's
 */
class TrackerCategoryUsageTest extends TestCase
{
    public function testACategoryATrackerNamesIsUsed(): void
    {
        $rows = $this->rows();

        self::assertTrue((new TrackerCategoryUsage($rows))->isUsed('marketing'));
        self::assertSame(['marketing'], $rows->askedCategories);
    }

    public function testACategoryNoTrackerNamesIsNotUsed(): void
    {
        $rows = $this->rows();

        self::assertFalse((new TrackerCategoryUsage($rows))->isUsed('preferences'));
        self::assertSame(['preferences'], $rows->askedCategories);
    }

    public function testNoTrackerAtAllUsesNoCategory(): void
    {
        self::assertFalse((new TrackerCategoryUsage(new TrackerRowsFake()))->isUsed('statistics'));
    }

    private function rows(): TrackerRowsFake
    {
        return new TrackerRowsFake([
            ['pattern' => '_ga', 'storage_kind' => 'cookie', 'category_code' => 'statistics', 'is_required' => false],
            ['pattern' => '_fbp', 'storage_kind' => 'cookie', 'category_code' => 'marketing', 'is_required' => false],
        ]);
    }
}
