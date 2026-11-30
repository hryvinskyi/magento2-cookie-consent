<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

/**
 * The storefront environment of a store could not be entered, so its wording could not be read
 *
 * The store does not exist or has no storefront, another store's environment is emulated and cannot be left for
 * this one, or entering it failed. Nothing about the current request was changed. The message is for the log.
 */
class StoreEnvironmentException extends \RuntimeException
{
}
