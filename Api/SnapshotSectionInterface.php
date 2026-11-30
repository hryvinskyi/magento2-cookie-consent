<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * One part of what a store asks its visitors, as it goes into the store's policy snapshot
 *
 * A snapshot is the content a policy hash stands for. Its sections come from a pool declared in the global
 * di.xml: a module that adds something a visitor is shown adds a section, and the hash covers it from then on.
 *
 * What a section returns is written as canonical JSON, so it holds integers, UTF-8 strings, booleans, lists and
 * maps with string keys only. A float, a null or a string that is not UTF-8 makes the whole snapshot unavailable.
 * An empty PHP array is written as an empty list: a section that would hold an empty map leaves that key out
 * instead. The order of a list is content (categories are shown in it); the order of a map's keys is not.
 *
 * @api
 */
interface SnapshotSectionInterface
{
    /**
     * The section's key in the snapshot, in the category-code grammar, unique in the pool
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The section of a store, built from its uncached sources, as a visitor of that store reads them
     *
     * A section that cannot be built throws: the snapshot of that store is then unavailable as a whole, since a
     * partial snapshot would prove something the store did not show.
     *
     * @param int $storeId
     * @return array<string, mixed>
     */
    public function build(int $storeId): array;
}
