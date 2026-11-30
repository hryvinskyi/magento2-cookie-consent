<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Consent;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;

/**
 * Matches the whole string: a trailing line break is not part of a code
 */
class CategoryCodeGrammar implements CategoryCodeGrammarInterface
{
    /**
     * @inheritDoc
     */
    public function isValid(string $code): bool
    {
        return preg_match('/' . self::PATTERN . '/D', $code) === 1;
    }
}
