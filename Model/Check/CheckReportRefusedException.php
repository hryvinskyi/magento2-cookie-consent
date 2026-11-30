<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * A report whose token names no running run
 *
 * An unknown token, an expired run, a finished one, a stopped one and one that reached its report limit all end
 * here, and the storefront answers them the same way, so a caller learns nothing about why.
 */
class CheckReportRefusedException extends \RuntimeException
{
}
