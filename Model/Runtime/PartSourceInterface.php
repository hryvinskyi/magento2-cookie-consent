<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * Reads the source of a runtime file through the view-file fallback of a design
 */
interface PartSourceInterface
{
    /**
     * The file's content; an empty string when it cannot be read
     *
     * @param string $fileId `Vendor_Module::path/file.js`
     * @param array{area:string,theme?:string,locale?:string} $design the design the file is read for; a theme
     *        or locale it does not name is the one the application currently runs with
     * @return string
     */
    public function read(string $fileId, array $design): string;
}
