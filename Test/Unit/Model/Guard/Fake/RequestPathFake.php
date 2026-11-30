<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Model\Guard\RequestPathInterface;

/**
 * The request path a test says the request has
 */
class RequestPathFake implements RequestPathInterface
{
    public function __construct(public string $path = '/checkout/cart/')
    {
    }

    public function current(): string
    {
        return $this->path;
    }
}
