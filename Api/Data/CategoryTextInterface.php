<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The name and description a merchant typed for a category, for one store view or as the default (store 0)
 *
 * Immutable. Plain text: whoever prints it escapes it. An empty field means "not set": a visitor then reads the
 * default text's field, and after that the category's translated phrase.
 *
 * @api
 */
interface CategoryTextInterface
{
    /**
     * The store view the text is for; 0 is the default text
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * The name, trimmed; empty when this text leaves it to the next step
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The description, trimmed; empty when this text leaves it to the next step
     *
     * @return string
     */
    public function getDescription(): string;
}
