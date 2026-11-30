<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * What the merchant said about the language of a store view's banner texts
 *
 * A store view whose language differs from the language of the Default texts, and which has no texts of its own,
 * shows the Default texts as they are. The merchant can say that is intended, so the setup and the overview stop
 * asking for a translation. It changes only that reminder: the texts visitors see stay as they are, so nothing on
 * the storefront reads it.
 */
interface TextLanguageSettingsInterface
{
    /**
     * Whether the store view keeps the Default texts on purpose
     *
     * @param int $storeId
     * @return bool
     */
    public function keepsDefaultTexts(int $storeId): bool;
}
