<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;

/**
 * The tracker resource as it answers when another save of the same pattern commits between the check and the insert
 */
class PatternBlindTrackerResource extends Tracker
{
    /**
     * @inheritDoc
     */
    public function isPatternTaken(StorageKind $kind, string $pattern, ?int $exceptId): bool
    {
        return false;
    }
}
