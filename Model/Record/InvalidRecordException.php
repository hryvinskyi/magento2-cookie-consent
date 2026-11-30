<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

/**
 * A consent record that cannot exist
 *
 * Carries a machine-readable reason and no text meant for a person, and never the refused value: the value may be
 * a caller's address or client text.
 */
class InvalidRecordException extends \DomainException
{
    /**
     * @param InvalidRecordReason $reason
     */
    public function __construct(private readonly InvalidRecordReason $reason)
    {
        parent::__construct('The consent record is refused: ' . $reason->value);
    }

    /**
     * Why the record was refused
     *
     * @return InvalidRecordReason
     */
    public function getReason(): InvalidRecordReason
    {
        return $this->reason;
    }
}
