<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Magento\Framework\Code\Minifier\AdapterInterface;

/**
 * Minifies by removing every line break and the indentation after it, or throws the failure it was given
 */
class MinifierFake implements AdapterInterface
{
    /**
     * @var int
     */
    public int $calls = 0;

    /**
     * @param \Throwable|null $failure
     */
    public function __construct(private readonly ?\Throwable $failure = null)
    {
    }

    /**
     * @param string $content
     * @return string
     */
    public function minify($content)
    {
        ++$this->calls;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return (string) preg_replace('/\n\s*/', '', $content);
    }
}
