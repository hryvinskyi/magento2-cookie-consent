<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\File;

/**
 * Recognises the address of the runtime file in a page
 */
interface RuntimeFileAddressInterface
{
    /**
     * Whether an address loads the runtime file
     *
     * Its path ends, at a path segment, with the file's deployed path, plain or minified; a query string is ignored.
     *
     * @param string $address
     * @return bool
     */
    public function isAddress(string $address): bool;
}
