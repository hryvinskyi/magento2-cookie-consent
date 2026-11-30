<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;

/**
 * A blocking rule source that says, in its own words, what it does on a store view
 *
 * Optional: an item of the blocking rule source pool implements it beside BlockingRuleSourceInterface, and the
 * consent admin then shows the source as it describes itself. A source that does not implement it is shown as a
 * plain row built from its rules. Nothing a source describes changes what is held back: its rules alone do that.
 * The description is built through RuleSourceDescriptionFactoryInterface, worded in the implementing module's
 * phrases.
 *
 * @api
 */
interface BlockingRuleSourceDescriptionInterface
{
    /**
     * What the source does on a storefront store view
     *
     * @param int $storeId
     * @return RuleSourceDescriptionInterface
     */
    public function describe(int $storeId): RuleSourceDescriptionInterface;
}
