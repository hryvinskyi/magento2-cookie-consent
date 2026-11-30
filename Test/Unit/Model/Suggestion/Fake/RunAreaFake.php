<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RunAreaInterface;

/**
 * An area the test names
 */
class RunAreaFake implements RunAreaInterface
{
    public function __construct(public string $code = 'crontab')
    {
    }

    public function code(): string
    {
        return $this->code;
    }
}
