<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What one request for text help answered
 *
 * Built through Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface. An answered result carries texts and no
 * reason; an unanswered one carries no text and may carry a worded reason. Nothing in it is stored: a suggestion or a
 * translation is a draft until a person saves it.
 *
 * @api
 */
interface TextHelpResultInterface
{
    /**
     * How the request ended
     *
     * @return TextHelpOutcome
     */
    public function getOutcome(): TextHelpOutcome;

    /**
     * The suggested purpose, or the translated text
     *
     * @return string empty unless answered
     */
    public function getText(): string;

    /**
     * The code of the suggested category
     *
     * @return string empty when none is suggested; always empty for a translation
     */
    public function getCategoryCode(): string;

    /**
     * Who sets the tracker, as suggested
     *
     * @return string empty when none is suggested; always empty for a translation
     */
    public function getProvider(): string;

    /**
     * The address of the provider's privacy page, as suggested
     *
     * @return string an absolute https address, or empty; always empty for a translation
     */
    public function getProviderUrl(): string;

    /**
     * How long the tracker keeps what it stores, as suggested
     *
     * @return string empty when none is suggested; always empty for a translation
     */
    public function getRetention(): string;

    /**
     * The implementation's worded reason for an unanswered request, shown as plain text
     *
     * @return string empty when answered, and may be empty when not
     */
    public function getReason(): string;
}
