<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * Joins a list of parts and the composition root into the runtime's one closure
 */
interface ClosureAssemblerInterface
{
    /** The composition root: the last file of the closure and the only one that runs when it is parsed */
    public const MAIN_FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/main.js';

    /**
     * One minified classic script of the parts' files and the composition root
     *
     * A closure holding `var parts = {}`, the parts' files in the order given, then the composition root.
     *
     * @param array<string,RuntimePartInterface> $parts by code, in the order to join
     * @param array{area:string,theme?:string,locale?:string} $design the design the files are read for
     * @param array<string,scalar> $context whose closure this is, as the assembler's own log lines should say
     *     it (a store, a file): added to the context of the line logged when the closure cannot be minified
     * @return string
     * @throws RuntimeUnavailableException a file is missing or empty; the message names the file
     */
    public function assemble(array $parts, array $design, array $context = []): string;
}
