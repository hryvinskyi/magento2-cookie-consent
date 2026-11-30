<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A category as the store view showed it when the record's decision was made, and whether the record allows it
 *
 * The name and the description are the snapshot's wording: what the store showed, to be printed as text, never as
 * markup.
 *
 * @api
 */
interface RecordCategoryStateInterface
{
    /**
     * The category's code
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The category's name as the store view showed it
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The category's description as the store view showed it
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * Whether the category is essential: always on, whatever the visitor chose
     *
     * @return bool
     */
    public function isEssential(): bool;

    /**
     * Whether the record grants the category
     *
     * @return bool
     */
    public function isAllowed(): bool;
}
