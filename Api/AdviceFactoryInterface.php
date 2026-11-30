<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;

/**
 * Creates what an advisor answers, one method per outcome
 *
 * @api
 */
interface AdviceFactoryInterface
{
    /**
     * The advisor proposes this tracker
     *
     * @param SuggestionInterface $suggestion
     * @return AdviceInterface with AdviceOutcome::Suggested
     */
    public function suggested(SuggestionInterface $suggestion): AdviceInterface;

    /**
     * The advisor tried and has no proposal; the attempt counts
     *
     * @return AdviceInterface with AdviceOutcome::Nothing
     */
    public function nothing(): AdviceInterface;

    /**
     * The advisor did not try: switched off, not configured, over a limit of its own; no attempt counts
     *
     * @return AdviceInterface with AdviceOutcome::Unavailable
     */
    public function unavailable(): AdviceInterface;
}
