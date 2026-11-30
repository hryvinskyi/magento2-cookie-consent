<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What one call to an advisor ended with, as a value
 *
 * Valid by construction (see the advice factory): a suggestion exactly when the outcome is AdviceOutcome::Suggested.
 *
 * @api
 */
interface AdviceInterface
{
    /**
     * How the call ended
     *
     * @return AdviceOutcome
     */
    public function getOutcome(): AdviceOutcome;

    /**
     * The proposal; null unless the outcome is AdviceOutcome::Suggested
     *
     * @return SuggestionInterface|null
     */
    public function getSuggestion(): ?SuggestionInterface;
}
