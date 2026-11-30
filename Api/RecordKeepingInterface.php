<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * What a consent record keeps and for how long, as the settings say it now
 *
 * Facts only: whoever tells a person composes the sentence. A record never holds a name, an e-mail address or a
 * full network address.
 *
 * @api
 */
interface RecordKeepingInterface
{
    public const ADDRESS_ANONYMISED = 'anonymised';
    public const ADDRESS_NOTHING = 'nothing';

    /**
     * For how many days a record is kept after the server recorded it
     *
     * @return int
     */
    public function getRetentionDays(): int;

    /**
     * What a record keeps of the caller's network address: `anonymised` or `nothing`
     *
     * For one store view, that store view's mode. For null, the mode every store view agrees on, or null when they
     * differ.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getAddressMode(?int $storeId): ?string;

    /**
     * Whether a record keeps the caller's user agent; the recorder always keeps it, cleaned and cut
     *
     * @return bool
     */
    public function keepsUserAgent(): bool;
}
