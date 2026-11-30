<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;

/**
 * A refusal as the recording fake raises it: the HTTP status the real one answers with, the field it names, and
 * the seconds a retry is asked for
 */
class Refused extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly ?DecisionField $field = null,
        public readonly ?int $retryAfter = null
    ) {
        parent::__construct('Refused with ' . $status);
    }
}
