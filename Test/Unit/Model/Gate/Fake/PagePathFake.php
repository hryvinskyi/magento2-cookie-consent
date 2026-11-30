<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake;

use Hryvinskyi\CookieConsent\Model\Gate\PagePathInterface;

/**
 * The path of the page's address it was given
 */
class PagePathFake implements PagePathInterface
{
    public function __construct(public string $path = '/')
    {
    }

    public function current(): string
    {
        return $this->path;
    }
}
