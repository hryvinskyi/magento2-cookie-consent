<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * A part that is always on the page and has no settings: declared as a virtual type with its code and file id,
 * so such a part needs no class of its own
 */
class Part implements RuntimePartInterface
{
    /**
     * @param string $code
     * @param string $fileId
     */
    public function __construct(
        private readonly string $code,
        private readonly string $fileId
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getFileId(): string
    {
        return $this->fileId;
    }

    /**
     * @inheritDoc
     */
    public function isActive(int $storeId): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function config(int $storeId): array
    {
        return [];
    }
}
