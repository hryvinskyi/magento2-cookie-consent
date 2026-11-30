<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleData;
use Hryvinskyi\CookieConsent\Model\Rule\RuleEntryFactoryInterface;

/**
 * Builds the real rule set entry, as the container's factory would
 */
class RuleEntryFactoryFake implements RuleEntryFactoryInterface
{
    public function create(
        RulePatternInterface $pattern,
        string $categoryCode,
        string $label,
        ?int $ruleId,
        bool $placeholder,
        string $placeholderTitle,
        string $provider
    ): BlockingRuleDataInterface {
        return new BlockingRuleData(
            new CategoryCodeGrammar(),
            $pattern,
            $categoryCode,
            $label,
            $ruleId,
            $placeholder,
            $placeholderTitle,
            $provider
        );
    }
}
