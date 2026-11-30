<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake;

use Hryvinskyi\CookieConsent\Api\AttentionItemFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Model\Attention\AttentionItem;

/**
 * Builds the module's own item class, as the generated factory does
 */
class AttentionItemFactoryFake implements AttentionItemFactoryInterface
{
    public function create(
        string $code,
        AttentionSeverity $severity,
        string $title,
        string $detail,
        string $actionLabel,
        string $actionRoute,
        array $actionParams,
        int $sortOrder
    ): AttentionItemInterface {
        return new AttentionItem(
            $code,
            $severity,
            $title,
            $detail,
            $actionLabel,
            $actionRoute,
            $actionParams,
            $sortOrder
        );
    }
}
