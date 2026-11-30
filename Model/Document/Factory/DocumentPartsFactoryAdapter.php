<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document\Factory;

use Hryvinskyi\CookieConsent\Model\Document\DocumentPartsFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Document\LabelTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Document\LabelTranslatorInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Document\TimeFormatterInterface;
use Hryvinskyi\CookieConsent\Model\Document\TimeFormatterInterfaceFactory;

/**
 * Delegates to the generated factories of the labels and the times
 */
class DocumentPartsFactoryAdapter implements DocumentPartsFactoryInterface
{
    /**
     * @param LabelTranslatorInterfaceFactory $labels
     * @param TimeFormatterInterfaceFactory $times
     */
    public function __construct(
        private readonly LabelTranslatorInterfaceFactory $labels,
        private readonly TimeFormatterInterfaceFactory $times
    ) {
    }

    /**
     * @inheritDoc
     */
    public function labels(string $locale): LabelTranslatorInterface
    {
        return $this->labels->create(['locale' => $locale]);
    }

    /**
     * @inheritDoc
     */
    public function times(string $locale, string $timezone): TimeFormatterInterface
    {
        return $this->times->create(['locale' => $locale, 'timezone' => $timezone]);
    }
}
