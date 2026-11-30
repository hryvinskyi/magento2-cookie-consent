<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

/**
 * A value has no single canonical JSON spelling: a float, a null, a string that is not UTF-8, an object, or a map
 * with a key that is not a string
 *
 * The message names where in the data the value sits, never the value itself.
 */
class NonCanonicalValueException extends \InvalidArgumentException
{
}
