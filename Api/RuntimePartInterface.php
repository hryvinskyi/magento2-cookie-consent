<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * One file of the storefront's consent runtime, and its slice of the runtime's settings
 *
 * A part is declared as an item of the `parts` argument of Hryvinskyi\CookieConsent\Model\Runtime\PartPool in a
 * global di.xml: `{part, sortOrder}`. A part that needs no settings is a virtual type of
 * Hryvinskyi\CookieConsent\Model\Runtime\Part with its code and file id; a part with settings is a class of its
 * own implementing this interface.
 *
 * The file is a classic-script fragment that only assigns `parts['<code>'] = function (deps) { … }` and does
 * nothing else when the script is parsed. Two scripts join part files into one closure: the store's script joins
 * the store's active parts, and the runtime file every declared part, whether or not a store uses it. So a part
 * file must do nothing when parsed even on a store that does not start the part; the composition root calls the
 * factory of each part the settings start, with its ports and its slice.
 *
 * Everything a part answers is printed into a page the page cache shares between visitors: it may depend on the
 * store alone, never on a visitor, a session, a customer or a request, and it holds nothing private.
 *
 * @api
 */
interface RuntimePartInterface
{
    /**
     * The part's code: a lower-case letter, then up to 63 lower-case letters, digits, `_` and `-`
     *
     * It is also the key of the part's slice in the settings document and the base name of its file.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * The view file of the part, `Vendor_Module::js/runtime/<code>.js`; a theme may override it
     *
     * @return string
     */
    public function getFileId(): string;

    /**
     * Whether the store's page starts the part
     *
     * @param int $storeId
     * @return bool
     */
    public function isActive(int $storeId): bool;

    /**
     * The part's slice of the settings document for the store: plain JSON data
     *
     * Null, booleans, integers, finite floats, UTF-8 strings and arrays of them, nested at most 32 deep. A slice
     * holding anything else is refused and the part is left out of the page. An empty slice is not printed.
     *
     * @param int $storeId
     * @return array<array-key, mixed>
     */
    public function config(int $storeId): array;
}
