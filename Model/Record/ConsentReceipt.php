<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface;

/**
 * The receipt of a stored record: its consent id and the time the server recorded it
 */
class ConsentReceipt implements ConsentReceiptInterface
{
    /**
     * @param string $consentId
     * @param int $recordedAt
     */
    public function __construct(
        private readonly string $consentId,
        private readonly int $recordedAt
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getConsentId(): string
    {
        return $this->consentId;
    }

    /**
     * @inheritDoc
     */
    public function getRecordedAt(): int
    {
        return $this->recordedAt;
    }
}
