<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * The colours a store owner gives the banner, its dialog and the settings button in place of the look's own, read
 * for one store view
 *
 * Each colour is `#` and six lower-case hexadecimal digits, or empty. Empty means the look's colour applies. A value
 * can reach the configuration without passing the settings form (a deployment file, the command line), so nothing
 * stored is trusted: a value that is not a six-digit colour reads as empty, as a colour never set does.
 *
 * @api
 */
interface BannerColoursInterface
{
    /**
     * The background of the banner and its dialog; empty for the look's background
     *
     * @param int $storeId
     * @return string
     */
    public function getBackground(int $storeId): string;

    /**
     * The colour of the banner's text; empty for the look's text colour, or the one that reads best on the background
     *
     * @param int $storeId
     * @return string
     */
    public function getText(int $storeId): string;

    /**
     * The colour of the text on the buttons; empty for the look's button text
     *
     * @param int $storeId
     * @return string
     */
    public function getButtonText(int $storeId): string;
}
