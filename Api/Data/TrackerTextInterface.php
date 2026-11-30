<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a tracker is for and how long it is kept, as a merchant typed it for one store view or as the default (store 0)
 *
 * Immutable. Plain text: whoever prints it escapes it. An empty field means "not set": a visitor then reads the
 * default text's field, and after that the tracker's translated phrase.
 *
 * @api
 */
interface TrackerTextInterface
{
    /**
     * The store view the text is for; 0 is the default text
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * What the tracker is for, trimmed; empty when this text leaves it to the next step
     *
     * @return string
     */
    public function getPurpose(): string;

    /**
     * How long what it stores is kept, trimmed; empty when this text leaves it to the next step
     *
     * @return string
     */
    public function getRetention(): string;
}
