<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * One part of what a store view shows, counted for the texts it shows in another language
 *
 * A text shows another language when it is neither the store view's own nor in the store view's language: it falls
 * back to a default text written in the default language, or to an untranslated source phrase. A text missing
 * altogether is not counted here. A module adds a part to the `textCoverageSources` argument of the text coverage.
 *
 * @api
 */
interface TextCoverageSourceInterface
{
    /**
     * The part's code, in the category-code grammar; unique among the parts
     *
     * @return string
     */
    public function code(): string;

    /**
     * How many of the part's texts the store view shows in another language
     *
     * @param int $storeId a store view, never the admin store
     * @return int
     */
    public function missing(int $storeId): int;
}
