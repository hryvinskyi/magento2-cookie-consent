<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The server's answer that a consent is recorded
 *
 * A browser that sends the same decision again gets the same receipt, with the time the first call was recorded.
 * As JSON its keys are `consent_id` and `recorded_at`.
 *
 * @api
 */
interface ConsentReceiptInterface
{
    /**
     * The id of the recorded consent
     *
     * @return string
     */
    public function getConsentId(): string;

    /**
     * When the server recorded the consent, by its own clock, in unix seconds
     *
     * @return int
     */
    public function getRecordedAt(): int;
}
