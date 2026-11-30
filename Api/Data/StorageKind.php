<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Where a declared tracker keeps what it stores
 *
 * A tracker pattern is unique per kind, and a name is matched only against trackers of its own kind.
 *
 * @api
 */
enum StorageKind: string
{
    case Cookie = 'cookie';
    case LocalStorage = 'local_storage';
    case SessionStorage = 'session_storage';
    case IndexedDb = 'indexed_db';

    /** A request to another host that stores nothing in the browser but identifies it, such as a tracking image */
    case Pixel = 'pixel';
}
