<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\CookieConsent\Model\Document\Line\HeadingLine;
use Hryvinskyi\CookieConsent\Model\Document\Line\PairLine;
use Hryvinskyi\CookieConsent\Model\Document\Line\ParagraphLine;
use Hryvinskyi\CookieConsent\Model\Document\SheetLineFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Document\SheetLineInterface;

/**
 * Builds the real blocks, as the container's factories would
 */
class SheetLineFactoryFake implements SheetLineFactoryInterface
{
    public function heading(string $text): SheetLineInterface
    {
        return new HeadingLine($text);
    }

    public function pair(string $label, string $value): SheetLineInterface
    {
        return new PairLine($label, $value);
    }

    public function paragraph(string $text): SheetLineInterface
    {
        return new ParagraphLine($text);
    }
}
