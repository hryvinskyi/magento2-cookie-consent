<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake;

use Hryvinskyi\CookieConsent\Model\Record\History\RecordChain;
use Hryvinskyi\CookieConsent\Model\Record\History\RecordChainFactoryInterface;

/**
 * Builds the real record chain, as the container's factory would
 */
class RecordChainFactoryFake implements RecordChainFactoryInterface
{
    public function create(array $recordIds, bool $cut): RecordChain
    {
        return new RecordChain($recordIds, $cut);
    }
}
