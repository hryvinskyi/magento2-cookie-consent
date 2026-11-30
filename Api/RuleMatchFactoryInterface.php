<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * Creates the answers of a rule set
 *
 * @api
 */
interface RuleMatchFactoryInterface
{
    /**
     * A rule match
     *
     * @param string $categoryCode in the category-code grammar
     * @param string $label may be empty
     * @param int|null $ruleId the id of the merchant's stored rule that won; null for a contributed rule
     * @param bool $placeholder whether a held-back embed is shown as a placeholder
     * @param string $placeholderTitle what the placeholder calls the embed; empty to use the label
     * @param string $provider who serves what the rule holds back; may be empty
     * @return RuleMatchInterface
     * @throws InvalidPatternException
     */
    public function create(
        string $categoryCode,
        string $label,
        ?int $ruleId = null,
        bool $placeholder = true,
        string $placeholderTitle = '',
        string $provider = ''
    ): RuleMatchInterface;
}
