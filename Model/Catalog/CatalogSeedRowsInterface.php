<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;

/**
 * Writes catalogue entries straight into the tracker table, as the installation declares them
 */
interface CatalogSeedRowsInterface
{
    /**
     * Insert a tracker row for each entry whose storage kind and pattern no row has yet; change no existing row
     *
     * Each row is a tracker taken from a catalogue and reviewed, with the entry's category, provider, required
     * flag and phrases, and no text. Nothing is announced and no revision is raised.
     *
     * @param list<KnownTrackerInterface> $entries
     * @return void
     */
    public function insertMissing(array $entries): void;
}
