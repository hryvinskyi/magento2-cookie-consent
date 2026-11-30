<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;

/**
 * Creates what a blocking rule source says about itself
 *
 * @api
 */
interface RuleSourceDescriptionFactoryInterface
{
    /**
     * A description; duplicate addresses are kept once, in the order first given
     *
     * @param string $label what the source is called; not empty
     * @param RuleSourceStatus $status
     * @param string $categoryCode in the category-code grammar when the status holds back, otherwise empty
     * @param string $reason one sentence; may be empty
     * @param list<string> $addresses the address fragments its rules cover, for display
     * @param string $howItWorks a sentence for the "How it works" panel; may be empty
     * @return RuleSourceDescriptionInterface
     * @throws \InvalidArgumentException the label is empty, or the category does not fit the status
     */
    public function create(
        string $label,
        RuleSourceStatus $status,
        string $categoryCode,
        string $reason,
        array $addresses,
        string $howItWorks = ''
    ): RuleSourceDescriptionInterface;
}
