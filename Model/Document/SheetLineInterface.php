<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

use Hryvinskyi\DocumentExport\Api\Pdf\PdfWriterInterface;

/**
 * One block of a record's sheet, already worded, that knows how a writer draws it
 */
interface SheetLineInterface
{
    /**
     * Draw the block through the writer
     *
     * @param PdfWriterInterface $writer
     * @return void
     */
    public function drawOn(PdfWriterInterface $writer): void;
}
