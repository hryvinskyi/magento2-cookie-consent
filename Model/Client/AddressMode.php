<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

/**
 * What a consent record keeps of the caller's address
 *
 * There is no mode that keeps a full address: the set is closed on purpose, so no setting can make a record hold
 * one.
 */
enum AddressMode: string
{
    /** The address with its host part zeroed */
    case Anonymised = 'anonymised';

    /** No address at all */
    case Nothing = 'nothing';
}
