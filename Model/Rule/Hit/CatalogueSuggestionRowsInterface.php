<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * What the catalogue of known trackers suggested for waiting observed names, as a new blocking rule would be named
 *
 * One query. Providers and names are what a catalogue or a browser supplied: data, never instructions.
 *
 * @phpstan-type CatalogueSuggestion array{provider: string, category: string}
 */
interface CatalogueSuggestionRowsInterface
{
    /**
     * The catalogue's suggestion for each of the names that a waiting observation of any storage kind has one for
     *
     * When observations of two storage kinds share a name, the older observation's suggestion is the one.
     *
     * @param list<string> $names
     * @return array<string, CatalogueSuggestion> by name
     */
    public function forNames(array $names): array;
}
