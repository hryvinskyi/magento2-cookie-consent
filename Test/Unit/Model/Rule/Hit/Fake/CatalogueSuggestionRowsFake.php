<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\CatalogueSuggestionRowsInterface;

/**
 * Answers the catalogue's suggestions a test sets, for the names asked about, and records each query
 *
 * @phpstan-import-type CatalogueSuggestion from CatalogueSuggestionRowsInterface
 */
class CatalogueSuggestionRowsFake implements CatalogueSuggestionRowsInterface
{
    /**
     * @var list<list<string>>
     */
    public array $asked = [];

    /**
     * @param array<string, CatalogueSuggestion> $suggestions
     */
    public function __construct(public array $suggestions = [])
    {
    }

    public function forNames(array $names): array
    {
        $this->asked[] = $names;

        return array_intersect_key($this->suggestions, array_flip($names));
    }
}
