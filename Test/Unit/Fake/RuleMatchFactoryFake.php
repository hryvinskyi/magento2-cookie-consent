<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\RuleMatchFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Rule\RuleMatch;

/**
 * Builds the real rule match, as the container's factory would
 */
class RuleMatchFactoryFake implements RuleMatchFactoryInterface
{
    public function create(
        string $categoryCode,
        string $label,
        ?int $ruleId = null,
        bool $placeholder = true,
        string $placeholderTitle = '',
        string $provider = ''
    ): RuleMatchInterface {
        return new RuleMatch(
            new CategoryCodeGrammar(),
            $categoryCode,
            $label,
            $ruleId,
            $placeholder,
            $placeholderTitle,
            $provider
        );
    }
}
