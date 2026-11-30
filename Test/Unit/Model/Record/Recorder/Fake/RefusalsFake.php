<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\RefusalsInterface;

/**
 * Raises each refusal with the status the web API answers it with
 */
class RefusalsFake implements RefusalsInterface
{
    public function notManaged(): never
    {
        throw new Refused(404);
    }

    public function invalidField(DecisionField $field): never
    {
        throw new Refused(400, $field);
    }

    public function throttled(): never
    {
        throw new Refused(429);
    }

    public function retryLater(int $seconds): never
    {
        throw new Refused(503, null, $seconds);
    }

    public function conflict(): never
    {
        throw new Refused(409);
    }
}
