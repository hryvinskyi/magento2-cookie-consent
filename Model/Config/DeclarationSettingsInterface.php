<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * How the cookie declaration of a store words what the settings decide, read for one store
 *
 * A value can reach the configuration without passing the settings form (a deployment file, the command line), so
 * it is checked again on every read by the rules a tracker's provider follows.
 */
interface DeclarationSettingsInterface
{
    /**
     * The name the declaration gives the store as the provider of its own trackers; null when none is set
     *
     * Trimmed, at most 100 characters, no control character; a stored value outside those rules counts as none.
     *
     * @param int $storeId
     * @return string|null
     */
    public function storeProvider(int $storeId): ?string;
}
