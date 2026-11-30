<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;

/**
 * A revision that is whatever the test sets; raising it adds one
 */
class PolicyRevisionFake implements PolicyRevisionInterface
{
    public function __construct(public int $revision = 1)
    {
    }

    public function current(): int
    {
        return $this->revision;
    }

    public function raise(RevisionCause $cause, string $detail = ''): int
    {
        return ++$this->revision;
    }
}
