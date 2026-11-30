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
 * A label of the sheet and its value
 */
class PairLine implements SheetLineInterface
{
    /**
     * @param string $label
     * @param string $value
     */
    public function __construct(
        private readonly string $label,
        private readonly string $value
    ) {
    }

    /**
     * @inheritDoc
     */
    public function drawOn(PdfWriterInterface $writer): void
    {
        $writer->pair($this->label, $this->value);
    }
}
