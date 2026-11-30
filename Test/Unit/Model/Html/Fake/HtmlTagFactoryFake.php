<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake;

use Hryvinskyi\CookieConsent\Model\Html\HtmlTag;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagInterface;

/**
 * Builds the real start tag value
 */
class HtmlTagFactoryFake implements HtmlTagFactoryInterface
{
    public function create(
        string $name,
        int $start,
        int $end,
        int $nameEnd,
        array $attributes,
        ?int $textStart = null,
        ?int $textEnd = null
    ): HtmlTagInterface {
        return new HtmlTag($name, $start, $end, $nameEnd, $attributes, $textStart, $textEnd);
    }
}
