<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * A report from a running run that cannot be taken: a body that is too large or not a JSON object, or a stage other
 * than the one the run waits for
 *
 * The run stays as it was.
 */
class InvalidCheckReportException extends \InvalidArgumentException
{
}
