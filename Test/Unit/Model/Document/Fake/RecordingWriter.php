<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\DocumentExport\Api\Pdf\PdfWriterInterface;

/**
 * A writer that notes each call in order, as `kind:text` or `pair:label|value`
 */
class RecordingWriter implements PdfWriterInterface
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    public function page(): void
    {
        $this->calls[] = 'page';
    }

    public function heading(string $text): void
    {
        $this->calls[] = 'heading:' . $text;
    }

    public function pair(string $label, string $value): void
    {
        $this->calls[] = 'pair:' . $label . '|' . $value;
    }

    public function paragraph(string $text): void
    {
        $this->calls[] = 'paragraph:' . $text;
    }

    public function finish(): string
    {
        $this->calls[] = 'finish';

        return '%PDF-recorded';
    }
}
