<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * Creates the suggestion policy's verdicts, one method for each kind
 */
interface SuggestionVerdictFactoryInterface
{
    /**
     * Declare this suggestion without a person
     *
     * @param SuggestionInterface $suggestion
     * @return SuggestionVerdict
     */
    public function declareSuggestion(SuggestionInterface $suggestion): SuggestionVerdict;

    /**
     * Remove the observation: a declared tracker already matches its name
     *
     * @return SuggestionVerdict
     */
    public function close(): SuggestionVerdict;

    /**
     * Leave the observation for a person, for this reason
     *
     * @param WaitReason $reason
     * @return SuggestionVerdict
     */
    public function wait(WaitReason $reason): SuggestionVerdict;
}
