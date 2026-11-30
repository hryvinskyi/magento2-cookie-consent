<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentCookieIssuerInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;

/**
 * Records every cookie it is asked to set again and says it set it
 */
class CookieIssuerFake implements ConsentCookieIssuerInterface
{
    /**
     * @var list<array{store: int, state: ConsentStateInterface, lifetime: int}>
     */
    public array $issued = [];

    public function reissue(int $storeId, ConsentStateInterface $state, int $lifetime): bool
    {
        $this->issued[] = ['store' => $storeId, 'state' => $state, 'lifetime' => $lifetime];

        return true;
    }
}
