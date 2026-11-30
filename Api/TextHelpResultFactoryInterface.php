<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;

/**
 * Creates what a request for text help answered, one method per shape of answer
 *
 * @api
 */
interface TextHelpResultFactoryInterface
{
    /**
     * A suggested purpose, with whatever else is known
     *
     * @param string $purpose
     * @param string $categoryCode empty when none is suggested
     * @param string $provider empty when none is suggested
     * @param string $providerUrl empty when none is suggested
     * @param string $retention empty when none is suggested
     * @return TextHelpResultInterface with TextHelpOutcome::Answered
     */
    public function suggested(
        string $purpose,
        string $categoryCode = '',
        string $provider = '',
        string $providerUrl = '',
        string $retention = ''
    ): TextHelpResultInterface;

    /**
     * A translated text
     *
     * @param string $text
     * @return TextHelpResultInterface with TextHelpOutcome::Answered
     */
    public function translated(string $text): TextHelpResultInterface;

    /**
     * No answer, for this reason
     *
     * @param TextHelpOutcome $outcome any outcome but TextHelpOutcome::Answered
     * @param string $reason the worded reason, shown as plain text; may be empty
     * @return TextHelpResultInterface
     * @throws \InvalidArgumentException the outcome is TextHelpOutcome::Answered
     */
    public function unanswered(TextHelpOutcome $outcome, string $reason = ''): TextHelpResultInterface;
}
