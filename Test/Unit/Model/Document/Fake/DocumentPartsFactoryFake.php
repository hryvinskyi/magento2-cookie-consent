<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Fake;

use Hryvinskyi\CookieConsent\Model\Document\DocumentPartsFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Document\LabelTranslatorInterface;
use Hryvinskyi\CookieConsent\Model\Document\TimeFormatterInterface;

/**
 * The reader's locale and zone noted as asked for
 */
class DocumentPartsFactoryFake implements DocumentPartsFactoryInterface
{
    /**
     * @var list<string>
     */
    public array $readers = [];

    public function labels(string $locale): LabelTranslatorInterface
    {
        $this->readers[] = 'labels:' . $locale;

        return new LabelsFake();
    }

    public function times(string $locale, string $timezone): TimeFormatterInterface
    {
        $this->readers[] = 'times:' . $locale . '|' . $timezone;

        return new TimesFake();
    }
}
