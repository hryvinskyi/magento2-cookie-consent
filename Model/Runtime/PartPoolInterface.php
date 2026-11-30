<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * Every declared runtime part, in the order the runtime joins them
 */
interface PartPoolInterface
{
    /**
     * The parts by sort order, then by code; keyed by code
     *
     * @return array<string, RuntimePartInterface>
     */
    public function parts(): array;
}
