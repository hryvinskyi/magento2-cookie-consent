<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * A part with a fixed code, file, activity and slice; either answer may be a failure it throws instead
 *
 * It records every question about a store it was asked: `isActive` and `config`, in order.
 */
class RuntimePartFake implements RuntimePartInterface
{
    /**
     * @var list<string>
     */
    public array $questions = [];

    /**
     * @param string $code
     * @param string|null $fileId the code's file in this module when null
     * @param bool|\Throwable $active
     * @param array<array-key, mixed>|\Throwable $slice
     */
    public function __construct(
        private readonly string $code,
        private readonly ?string $fileId = null,
        private readonly bool|\Throwable $active = true,
        private readonly array|\Throwable $slice = []
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getFileId(): string
    {
        return $this->fileId ?? 'Hryvinskyi_CookieConsent::js/runtime/' . $this->code . '.js';
    }

    public function isActive(int $storeId): bool
    {
        $this->questions[] = 'isActive';
        if ($this->active instanceof \Throwable) {
            throw $this->active;
        }

        return $this->active;
    }

    public function config(int $storeId): array
    {
        $this->questions[] = 'config';
        if ($this->slice instanceof \Throwable) {
            throw $this->slice;
        }

        return $this->slice;
    }
}
