<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Finds the declared tracker a storage name belongs to
 *
 * A value built once from a list of declared trackers: an instance comes from TrackerMatcherFactoryInterface, never
 * from injection. Among the trackers of the name's storage kind, an exact pattern equal to the name wins; otherwise
 * the matching wildcard pattern with the longest literal prefix, then the greater literal length, then the pattern
 * that sorts first byte by byte. The storefront script resolves the same way; the shared pattern vectors pin both.
 *
 * @api
 */
interface TrackerMatcherInterface
{
    /**
     * The tracker the name belongs to, or null when no declared pattern of that kind matches it
     *
     * @param string $name
     * @param StorageKind $kind
     * @return DeclaredTrackerInterface|null
     */
    public function match(string $name, StorageKind $kind): ?DeclaredTrackerInterface;
}
