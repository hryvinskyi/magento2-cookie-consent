<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\CookieConsent\ViewModel\Admin\NavigationCountInterface;

/**
 * A tab's count, or a counter that fails
 */
class CountFake implements NavigationCountInterface
{
    public function __construct(private readonly int $count, private readonly bool $fails = false)
    {
    }

    public function count(): int
    {
        if ($this->fails) {
            throw new \RuntimeException('The count could not be read.');
        }

        return $this->count;
    }
}
