<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * Reads the source of a runtime file of the storefront's current design
 */
interface PartSourceInterface
{
    /**
     * The file's content; an empty string when it cannot be read
     *
     * @param string $fileId `Vendor_Module::path/file.js`
     * @return string
     */
    public function read(string $fileId): string;
}
