<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * The settings of the gates of a store
 */
interface GateSettingsInterface
{
    /**
     * Whether the blocking rules also hold back what the page's own scripts create in the browser
     *
     * That is the scripts and embedded frames a script creates while the visitor browses.
     *
     * @param int $storeId
     * @return bool
     */
    public function guardsCreatedScripts(int $storeId): bool;
}
