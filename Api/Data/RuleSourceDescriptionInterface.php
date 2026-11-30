<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a contributed blocking rule source says it does on one store view, in words a merchant reads
 *
 * Valid by construction: the label is not empty, a held-back source names a category in the category-code grammar
 * and any other names none. Every text is already in the wording of the module that describes itself.
 *
 * @api
 */
interface RuleSourceDescriptionInterface
{
    /**
     * What the source is called, such as "Video tags"
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * What the source does on the store view
     *
     * @return RuleSourceStatus
     */
    public function getStatus(): RuleSourceStatus;

    /**
     * The code of the category its rules hold scripts back until; empty unless it holds something back
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * Why it does what it does, in one sentence; may be empty
     *
     * @return string
     */
    public function getReason(): string;

    /**
     * The address fragments its rules cover, for display, without duplicates
     *
     * @return list<string>
     */
    public function getAddresses(): array;

    /**
     * A sentence for the "How it works" panel; may be empty
     *
     * @return string
     */
    public function getHowItWorks(): string;
}
