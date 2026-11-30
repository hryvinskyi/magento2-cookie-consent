<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;

/**
 * Creates what is known of a tracker a purpose is asked for
 *
 * @api
 */
interface TextHelpDraftFactoryInterface
{
    /**
     * What is known of the tracker
     *
     * @param string $name the observed name, or the declared tracker's pattern
     * @param StorageKind $storageKind
     * @param string $provider empty when not known
     * @param string $initiatorHost the host of the script that set it; empty when not known
     * @param string $categoryCode empty when it has none yet
     * @param string $purpose the purpose it already has in the default language; empty when it has none
     * @return TextHelpDraftInterface
     * @throws \InvalidArgumentException the name is empty
     */
    public function create(
        string $name,
        StorageKind $storageKind,
        string $provider = '',
        string $initiatorHost = '',
        string $categoryCode = '',
        string $purpose = ''
    ): TextHelpDraftInterface;
}
