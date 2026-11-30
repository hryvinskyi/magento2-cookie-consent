<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * Why the policy of a store could not be built
 *
 * @api
 */
enum PolicyUnavailableReason: string
{
    /** No storefront store has this id; the admin store has no policy */
    case UnknownStore = 'unknown_store';

    /** The store's storefront environment could not be entered, so its wording could not be read */
    case StoreEnvironment = 'store_environment';

    /** What is stored does not make a valid policy, for example no essential category is left */
    case InvalidPolicy = 'invalid_policy';

    /** The content the policy's hash is taken of could not be built (see SnapshotUnavailableException) */
    case Snapshot = 'snapshot';
}
