<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Magento\Framework\Escaper;

/**
 * Escapes as the platform's escaper does for the three calls the header template makes, without its container
 */
class EscaperFake extends Escaper
{
    /**
     * @inheritDoc
     *
     * @param string|array<mixed>|null $data
     * @param array<mixed>|null $allowedTags
     */
    public function escapeHtml($data, $allowedTags = null)
    {
        return htmlspecialchars(is_scalar($data) ? (string) $data : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @inheritDoc
     */
    public function escapeHtmlAttr($string, $escapeSingleQuote = true)
    {
        return htmlspecialchars((string) $string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @inheritDoc
     */
    public function escapeUrl($string)
    {
        return htmlspecialchars((string) $string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
