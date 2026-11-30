<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document\Factory;

use Hryvinskyi\CookieConsent\Model\Document\Line\HeadingLineFactory;
use Hryvinskyi\CookieConsent\Model\Document\Line\PairLineFactory;
use Hryvinskyi\CookieConsent\Model\Document\Line\ParagraphLineFactory;
use Hryvinskyi\CookieConsent\Model\Document\SheetLineFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Document\SheetLineInterface;

/**
 * Delegates to the generated factories of the sheet's blocks
 */
class SheetLineFactoryAdapter implements SheetLineFactoryInterface
{
    /**
     * @param HeadingLineFactory $headings
     * @param PairLineFactory $pairs
     * @param ParagraphLineFactory $paragraphs
     */
    public function __construct(
        private readonly HeadingLineFactory $headings,
        private readonly PairLineFactory $pairs,
        private readonly ParagraphLineFactory $paragraphs
    ) {
    }

    /**
     * @inheritDoc
     */
    public function heading(string $text): SheetLineInterface
    {
        return $this->headings->create(['text' => $text]);
    }

    /**
     * @inheritDoc
     */
    public function pair(string $label, string $value): SheetLineInterface
    {
        return $this->pairs->create(['label' => $label, 'value' => $value]);
    }

    /**
     * @inheritDoc
     */
    public function paragraph(string $text): SheetLineInterface
    {
        return $this->paragraphs->create(['text' => $text]);
    }
}
