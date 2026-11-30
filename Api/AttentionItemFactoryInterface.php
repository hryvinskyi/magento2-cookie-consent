<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;

/**
 * Creates the items of the attention list, so a contributing module never builds one itself
 *
 * @api
 */
interface AttentionItemFactoryInterface
{
    /**
     * An item
     *
     * @param string $code a lower-case letter, then up to 63 of a-z, 0-9 and _
     * @param AttentionSeverity $severity
     * @param string $title worded and translated, not empty
     * @param string $detail worded and translated; may be empty
     * @param string $actionLabel worded and translated, not empty
     * @param string $actionRoute an admin route path, `route/controller/action`, never an address
     * @param array<string,string> $actionParams the route's parameters, each name a non-empty string
     * @param int $sortOrder the place among the items of the same severity, lower first
     * @return AttentionItemInterface
     * @throws \InvalidArgumentException for a value outside what is described here
     */
    public function create(
        string $code,
        AttentionSeverity $severity,
        string $title,
        string $detail,
        string $actionLabel,
        string $actionRoute,
        array $actionParams,
        int $sortOrder
    ): AttentionItemInterface;
}
