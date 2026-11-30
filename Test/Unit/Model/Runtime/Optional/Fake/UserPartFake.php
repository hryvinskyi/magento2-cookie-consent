<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * A part of this module's runtime directory that answers as told; a failure given is thrown when it is asked
 * whether it is active
 */
class UserPartFake implements RuntimePartInterface
{
    /**
     * @var int
     */
    public int $asked = 0;

    /**
     * @param string $code
     * @param bool $active
     * @param array<array-key, mixed> $slice
     * @param \Throwable|null $failure thrown when it is asked whether it is active
     */
    public function __construct(
        private readonly string $code,
        public bool $active = true,
        private readonly array $slice = [],
        private readonly ?\Throwable $failure = null
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getFileId(): string
    {
        return 'Hryvinskyi_CookieConsent::js/runtime/' . $this->code . '.js';
    }

    public function isActive(int $storeId): bool
    {
        ++$this->asked;
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->active;
    }

    public function config(int $storeId): array
    {
        return $this->slice;
    }
}
