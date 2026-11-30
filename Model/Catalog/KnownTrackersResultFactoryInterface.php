<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;

/**
 * Creates the result of declaring catalogue entries
 */
interface KnownTrackersResultFactoryInterface
{
    /**
     * A result
     *
     * Both lists are in the order the entries were given.
     *
     * @param list<KnownTrackerInterface> $declared
     * @param list<array{entry:KnownTrackerInterface,reason:TrackerRuleReason}> $skipped
     * @return KnownTrackersResultInterface
     */
    public function create(array $declared, array $skipped): KnownTrackersResultInterface;
}
