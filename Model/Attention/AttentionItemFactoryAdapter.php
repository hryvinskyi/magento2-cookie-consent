<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention;

use Hryvinskyi\CookieConsent\Api\AttentionItemFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;

/**
 * Delegates to the generated factory of the item's contract
 */
class AttentionItemFactoryAdapter implements AttentionItemFactoryInterface
{
    /**
     * @param AttentionItemInterfaceFactory $generated
     */
    public function __construct(private readonly AttentionItemInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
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
        return $this->generated->create([
            'code' => $code,
            'severity' => $severity,
            'title' => $title,
            'detail' => $detail,
            'actionLabel' => $actionLabel,
            'actionRoute' => $actionRoute,
            'actionParams' => $actionParams,
            'sortOrder' => $sortOrder,
        ]);
    }
}
