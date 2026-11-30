<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\DocumentExport\Api\Pdf\PdfWriterFactoryInterface;
use Hryvinskyi\DocumentExport\Api\Pdf\PdfWriterInterface;

/**
 * A new recording writer per document, each kept in the order it was asked for
 */
class PdfWriterFactoryFake implements PdfWriterFactoryInterface
{
    /**
     * @var list<RecordingWriter>
     */
    public array $writers = [];

    public function create(): PdfWriterInterface
    {
        $writer = new RecordingWriter();
        $this->writers[] = $writer;

        return $writer;
    }
}
