<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Model\Guard\ExemptNamesInterface;

/**
 * Exempts the names a test lists
 */
class ExemptNamesFake implements ExemptNamesInterface
{
    /**
     * @param list<string> $names
     */
    public function __construct(public array $names = ['PHPSESSID', 'hryvinskyi_cookie_consent'])
    {
    }

    public function covers(string $name): bool
    {
        return in_array($name, $this->names, true);
    }
}
