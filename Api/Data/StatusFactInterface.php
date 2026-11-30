<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One line of the status card: a label and its value, both worded and translated by the module that contributes it
 *
 * @api
 */
interface StatusFactInterface
{
    /**
     * What the fact is about, unique among the facts
     *
     * A lower-case letter, then lower-case letters, digits or underscores.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The label, never empty
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * The value, never empty
     *
     * @return string
     */
    public function getValue(): string;
}
