<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Delivery;

/**
 * How the runtime script reaches the page
 *
 * Inline prints the whole runtime into every page; external, the shipped default, names one file the browser
 * caches and loads synchronously in the head.
 */
enum DeliveryMode: string
{
    case Inline = 'inline';
    case External = 'external';
}
