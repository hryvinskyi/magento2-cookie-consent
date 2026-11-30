<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront\HtmlGateFixture;

use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScannerInterface;

/**
 * The real scanner behind a counter, or a scanner that fails, put in its place by a test
 */
class ScannerProbe implements HtmlTagScannerInterface
{
    /**
     * @var int
     */
    public int $scans = 0;

    /**
     * @param HtmlTagScanner $scanner
     * @param bool $failing whether every scan throws
     */
    public function __construct(private readonly HtmlTagScanner $scanner, private readonly bool $failing = false)
    {
    }

    /**
     * @inheritDoc
     */
    public function scan(string $html): array
    {
        ++$this->scans;
        if ($this->failing) {
            throw new \RuntimeException('The scanner of this test fails on purpose.');
        }

        return $this->scanner->scan($html);
    }
}
