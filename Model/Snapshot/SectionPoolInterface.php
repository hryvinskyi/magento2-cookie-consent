<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\SnapshotSectionInterface;

/**
 * The sections a policy snapshot is made of
 */
interface SectionPoolInterface
{
    /**
     * Every section, keyed by its code
     *
     * @return array<string, SnapshotSectionInterface>
     */
    public function sections(): array;
}
