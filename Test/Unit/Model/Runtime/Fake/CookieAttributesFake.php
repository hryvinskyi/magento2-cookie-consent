<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributes;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributesInterface;

/**
 * The same attributes for every store
 */
class CookieAttributesFake implements CookieAttributesInterface
{
    public function __construct(private readonly CookieAttributes $attributes)
    {
    }

    public function forStore(int $storeId): CookieAttributes
    {
        return $this->attributes;
    }
}
