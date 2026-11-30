<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * Declares, at installation, the platform's own storage items and this module's own, so that switching the cookie
 * guard on never blocks the store itself
 *
 * Only these two catalogues of the module, never the pool: what an installation holds must not depend on which
 * other modules happen to be present. Each entry whose storage kind and pattern no tracker has yet is written
 * straight into the tracker table — no repository, no policy-change announcement, no revision — as a tracker taken
 * from a catalogue and reviewed, with the entry's required flag and phrases and no text. A tracker that exists
 * already is left as it is, so declaring again changes nothing. Either catalogue failing stops the installation:
 * both are this module's own fixed lists.
 */
class PlatformCatalogSeed
{
    /**
     * @param KnownTrackerSourceInterface $platform the platform's own cookies and storage keys
     * @param KnownTrackerSourceInterface $own this module's own cookie and storage keys
     * @param CatalogSeedRowsInterface $rows
     */
    public function __construct(
        private readonly KnownTrackerSourceInterface $platform,
        private readonly KnownTrackerSourceInterface $own,
        private readonly CatalogSeedRowsInterface $rows
    ) {
    }

    /**
     * Declare every entry of the two catalogues that is not declared yet
     *
     * @return void
     */
    public function apply(): void
    {
        $entries = [];
        $seen = [];
        foreach ([$this->platform, $this->own] as $source) {
            foreach ($source->trackers() as $entry) {
                $key = $entry->getStorageKind()->value . ' ' . $entry->getPattern();
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $entries[] = $entry;
                }
            }
        }

        $this->rows->insertMissing($entries);
    }
}
