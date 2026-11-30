<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Declaration of the factory Magento generates for SuggestionVerdict
 * (`setup:di:compile` writes it to `generated/code`), so static analysis runs on an installation that has
 * not been compiled. Loaded through `scanFiles`, which reads the declaration without executing it.
 */
class SuggestionVerdictFactory
{
    /**
     * Create an instance
     *
     * @param array<string, mixed> $data constructor arguments by parameter name
     * @return SuggestionVerdict
     */
    public function create(array $data = []): SuggestionVerdict
    {
        throw new \BadMethodCallException('Declaration for static analysis only.');
    }
}
