<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Head;

/**
 * Where the consent runtime's two elements sit among the head tag manager's elements; lower renders first
 *
 * The settings document comes first because the runtime reads it the moment it runs; the runtime comes second and
 * runs before every script the head manager prints at its default order (100), so a tag that must be told the
 * consent before it loads only has to be registered at an order above RUNTIME. Elements of one order keep the
 * order they were registered in.
 *
 * @api
 */
interface HeadSortOrderInterface
{
    /** The `<script type="application/json">` element holding the runtime's settings */
    public const SETTINGS = 10;

    /** The runtime script, inline or external */
    public const RUNTIME = 20;
}
