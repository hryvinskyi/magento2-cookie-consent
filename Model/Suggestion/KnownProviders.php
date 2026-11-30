<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSourcesInterface;

/**
 * The known providers: every catalogue's entries, then the reviewed trackers, read in one query
 *
 * A catalogue that fails is left out and logged by the catalogue pool. A tracker declared without a person is not
 * reviewed, so what an advisor proposed never makes its own provider known.
 */
class KnownProviders implements KnownProvidersInterface
{
    /**
     * @param KnownTrackerSourcesInterface $catalogue
     * @param ReviewedProviderRowsInterface $reviewed
     */
    public function __construct(
        private readonly KnownTrackerSourcesInterface $catalogue,
        private readonly ReviewedProviderRowsInterface $reviewed
    ) {
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        $names = [];
        foreach ($this->catalogue->entries() as $entry) {
            $names[$entry->getProvider()] = true;
        }
        foreach ($this->reviewed->reviewedProviders() as $provider) {
            $names[$provider] = true;
        }
        unset($names['']);

        return array_map('strval', array_keys($names));
    }
}
