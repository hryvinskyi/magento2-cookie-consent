<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

/**
 * Creates the blocks of a record's sheet, one object per method
 */
interface SheetLineFactoryInterface
{
    /**
     * A heading
     *
     * @param string $text
     * @return SheetLineInterface
     */
    public function heading(string $text): SheetLineInterface;

    /**
     * A label and its value
     *
     * @param string $label
     * @param string $value
     * @return SheetLineInterface
     */
    public function pair(string $label, string $value): SheetLineInterface;

    /**
     * A paragraph
     *
     * @param string $text
     * @return SheetLineInterface
     */
    public function paragraph(string $text): SheetLineInterface;
}
