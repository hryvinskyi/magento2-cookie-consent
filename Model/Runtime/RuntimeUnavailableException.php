<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * The runtime cannot be made: the message says why and names the file or the parts
 *
 * The message is the cause alone, worded to follow an opening, with none of its own: each caller has one, such as
 * the store's script's critical line or the runtime file's build error.
 */
class RuntimeUnavailableException extends \RuntimeException
{
}
