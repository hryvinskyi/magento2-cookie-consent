<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Controller\Ui;

use Magento\Framework\Controller\Result\Raw;

/**
 * The platform's raw result, with what was set on it readable
 */
class RawResultSpy extends Raw
{
    public function contents(): mixed
    {
        return $this->contents;
    }

    public function code(): mixed
    {
        return $this->httpResponseCode;
    }

    public function header(string $name): mixed
    {
        foreach ($this->headers as $header) {
            if (is_array($header) && ($header['name'] ?? null) === $name) {
                return $header['value'] ?? null;
            }
        }

        return null;
    }
}
