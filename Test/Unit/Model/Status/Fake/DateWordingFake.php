<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake;

use Hryvinskyi\CookieConsent\Model\Status\DateWordingInterface;

/**
 * Words a moment as its UTC date, so a test reads which moment was worded
 */
class DateWordingFake implements DateWordingInterface
{
    public function day(int $at): string
    {
        return 'day ' . gmdate('Y-m-d', $at);
    }
}
