<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;

/**
 * The store a test says the request runs in, or the failure it says resolving it meets
 */
class CurrentStoreFake implements CurrentStoreInterface
{
    public function __construct(public int $id = 1, public ?\Throwable $failure = null)
    {
    }

    public function id(): int
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->id;
    }
}
