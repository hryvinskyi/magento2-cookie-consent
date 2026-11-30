<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document\Line;

use Hryvinskyi\CookieConsent\Model\Document\SheetLineInterface;
use Hryvinskyi\DocumentExport\Api\Pdf\PdfWriterInterface;

/**
 * A paragraph of the sheet
 */
class ParagraphLine implements SheetLineInterface
{
    /**
     * @param string $text
     */
    public function __construct(private readonly string $text)
    {
    }

    /**
     * @inheritDoc
     */
    public function drawOn(PdfWriterInterface $writer): void
    {
        $writer->paragraph($this->text);
    }
}
