<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Backend;

use Hryvinskyi\ConfigurationFields\Model\Config\Backend\Colour;

/**
 * Stores the accent colour as `#` and six lower-case hexadecimal digits, and refuses anything else, nothing included
 *
 * The colour form and the refusal are the colour field's: surrounding white space is dropped, either case is read,
 * and a refused value is named with the field. The colour reaches the storefront as a style value, so nothing else
 * may pass: no shorthand, no name, no function. Unlike the banner's own colours, the accent may not be left empty.
 */
class HexColour extends Colour
{
    /**
     * The accent must hold a colour
     *
     * @return bool
     */
    protected function refusesEmpty(): bool
    {
        return true;
    }
}
