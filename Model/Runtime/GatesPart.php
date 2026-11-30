<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;

/**
 * The gates: the part that opens markup held back until its category is allowed
 *
 * On every page that carries the runtime. Its slice is the codes of the store's active categories, in the policy's
 * order: gated markup that names any other code never opens. When the store's policy cannot be read the slice
 * cannot be built, and the part is left off the page.
 */
class GatesPart implements RuntimePartInterface
{
    public const CODE = 'gates';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/gates.js';

    /**
     * @param StorefrontPolicyInterface $policies
     */
    public function __construct(private readonly StorefrontPolicyInterface $policies)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * @inheritDoc
     */
    public function isActive(int $storeId): bool
    {
        return true;
    }

    /**
     * The codes of the store's active categories, in the policy's order
     *
     * @param int $storeId
     * @return list<string>
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    public function config(int $storeId): array
    {
        return $this->policies->forStore($storeId)->getCodes();
    }
}
