<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;

/**
 * A consent cookie name the test sets
 */
class ConsentCookieNamesFake implements ConsentCookieNamesInterface
{
    public function __construct(private readonly string $configured)
    {
    }

    public function configured(): string
    {
        return $this->configured;
    }

    public function testVariant(): string
    {
        return $this->configured . '_test';
    }

    public function marker(): string
    {
        return $this->configured . '_test_mode';
    }
}
