<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;

/**
 * Creates the drafts a person declares an observation with
 *
 * @api
 */
interface ObservationDraftFactoryInterface
{
    /**
     * A draft
     *
     * @param string $categoryCode
     * @param string $pattern empty to declare exactly the observed name
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose the default text of every store view
     * @param string $retention the default text of every store view
     * @param bool $holdBackHost whether to hold back scripts from the host that wrote the name
     * @return ObservationDraftInterface
     */
    public function create(
        string $categoryCode,
        string $pattern = '',
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = '',
        bool $holdBackHost = false
    ): ObservationDraftInterface;
}
