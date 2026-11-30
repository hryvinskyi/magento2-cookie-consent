<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface;
use Hryvinskyi\CookieConsent\Model\Record\ConsentReceipt;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ConsentReceiptFactoryInterface;

/**
 * Builds the real receipt, as the container's factory would
 */
class ReceiptFactoryFake implements ConsentReceiptFactoryInterface
{
    public function create(string $consentId, int $recordedAt): ConsentReceiptInterface
    {
        return new ConsentReceipt($consentId, $recordedAt);
    }
}
