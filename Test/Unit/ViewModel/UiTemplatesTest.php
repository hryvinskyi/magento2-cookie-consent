<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel;

use Hryvinskyi\CookieConsent\ViewModel\UiTemplates;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use PHPUnit\Framework\TestCase;

/**
 * The banner's and the trigger's templates get the escaper they were given, through a view model a layout may pass
 */
class UiTemplatesTest extends TestCase
{
    public function testTheTemplatesGetTheEscaperTheyWereGiven(): void
    {
        $escaper = new Escaper();
        $templates = new UiTemplates($escaper);

        self::assertInstanceOf(ArgumentInterface::class, $templates);
        self::assertSame($escaper, $templates->escaper());
    }
}
