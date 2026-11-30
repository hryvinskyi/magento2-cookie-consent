<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyCategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\PolicyCategory;

/**
 * Builds the real policy category, as the container's factory would
 */
class PolicyCategoryFactoryFake implements PolicyCategoryFactoryInterface
{
    public function create(string $code, bool $essential, string $name, string $description): PolicyCategoryInterface
    {
        return new PolicyCategory(new CategoryCodeGrammar(), $code, $essential, $name, $description);
    }
}
