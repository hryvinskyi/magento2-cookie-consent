<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * The `declared` mode's rule for an undeclared cookie: it is written; being reported is all that happens to it
 */
class LetUnknownThrough implements UnknownCookieRuleInterface
{
    /**
     * @inheritDoc
     */
    public function allows(int $storeId): bool
    {
        return true;
    }
}
