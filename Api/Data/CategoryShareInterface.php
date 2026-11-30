<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How many of the decisions with a choice allowed one optional category
 *
 * The share is counted against the decisions with a choice (accept all, own choice, reject all) of the period,
 * which {@see ChoiceOverviewInterface::getCategoryBase()} states, and only those decisions' grants are counted: a
 * withdrawal or a privacy signal moves no share.
 *
 * @api
 */
interface CategoryShareInterface
{
    /**
     * The category's code
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The category's name in the language of the person reading
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The decisions of the period that allowed the category
     *
     * @return int
     */
    public function getGranted(): int;

    /**
     * The share of the decisions with a choice that allowed the category
     *
     * @return int whole percent of the decisions with a choice, 0 to 100
     */
    public function getShare(): int;
}
