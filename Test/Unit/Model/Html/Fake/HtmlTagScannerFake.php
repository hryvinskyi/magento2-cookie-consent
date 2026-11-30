<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake;

use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScannerInterface;

/**
 * The real scanner behind a counter, or a scanner that throws the error it was given
 */
class HtmlTagScannerFake implements HtmlTagScannerInterface
{
    /**
     * @var int
     */
    public int $scans = 0;

    public function __construct(private readonly ?\Throwable $failure = null)
    {
    }

    public function scan(string $html): array
    {
        ++$this->scans;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return (new HtmlTagScanner(new HtmlTagFactoryFake()))->scan($html);
    }
}
