<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

use Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface;

/**
 * Creates consent receipts
 */
interface ConsentReceiptFactoryInterface
{
    /**
     * The receipt of a stored record
     *
     * @param string $consentId
     * @param int $recordedAt unix seconds
     * @return ConsentReceiptInterface
     */
    public function create(string $consentId, int $recordedAt): ConsentReceiptInterface;
}
