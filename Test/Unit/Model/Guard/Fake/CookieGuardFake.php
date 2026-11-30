<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Model\Guard\CookieGuardInterface;

/**
 * Allows the names a test lists, and keeps every name it was asked about
 */
class CookieGuardFake implements CookieGuardInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param list<string> $allowed
     */
    public function __construct(public array $allowed = [])
    {
    }

    public function allows(string $name): bool
    {
        $this->asked[] = $name;

        return in_array($name, $this->allowed, true);
    }
}
