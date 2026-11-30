<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprint;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;

/**
 * One caller: an anonymised address, a user agent and a throttle subject
 */
class FingerprintFake implements ClientFingerprintInterface
{
    public function __construct(
        public string $userAgent = 'Test agent',
        public string $subject = 'client-subject',
        public ?string $ip = '203.0.113.0'
    ) {
    }

    public function current(): ClientFingerprint
    {
        return new ClientFingerprint($this->userAgent, $this->subject, $this->ip);
    }
}
