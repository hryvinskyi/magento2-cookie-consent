<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

use Hryvinskyi\CookieConsent\Api\ConsentRecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\RecordDocumentInterface;
use Hryvinskyi\DocumentExport\Api\Pdf\PdfWriterFactoryInterface;

/**
 * Makes a record's document: the record described, laid out as a sheet for the reader, drawn by a writer of its own
 */
class RecordDocument implements RecordDocumentInterface
{
    /**
     * @param ConsentRecordDetailInterface $details
     * @param RecordSheet $sheet
     * @param DocumentPartsFactoryInterface $parts
     * @param PdfWriterFactoryInterface $writers
     */
    public function __construct(
        private readonly ConsentRecordDetailInterface $details,
        private readonly RecordSheet $sheet,
        private readonly DocumentPartsFactoryInterface $parts,
        private readonly PdfWriterFactoryInterface $writers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function pdf(string $consentId, string $locale, string $timezone): string
    {
        $lines = $this->sheet->lines(
            $this->details->describe($consentId),
            $this->parts->labels($locale),
            $this->parts->times($locale, $timezone)
        );
        $writer = $this->writers->create();
        $writer->page();
        foreach ($lines as $line) {
            $line->drawOn($writer);
        }

        return $writer->finish();
    }
}
